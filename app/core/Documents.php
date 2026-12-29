<?php
declare(strict_types=1);

namespace App\Core;

/** Nghiep vu tai lieu (com_document): quyen truy cap, phien ban, lich su, trinh/duyet. */
final class Documents
{
    public const STATUS = ['draft', 'in_review', 'approved', 'archived'];
    public const CONF = ['public', 'internal', 'confidential'];

    /**
     * Quyen cua nguoi dung tren tai lieu.
     * @return array{view:bool,edit:bool,share:bool,approve:bool,delete:bool}
     */
    public static function perms(array $d, ?int $uid = null): array
    {
        $uid ??= (int) di('auth')->id();
        $none = ['view' => false, 'edit' => false, 'share' => false, 'approve' => false, 'delete' => false];
        if (!$uid) {
            return $none;
        }
        $acl = di('acl');
        if ($acl->isSuper()) {
            return ['view' => true, 'edit' => $d['status'] !== 'archived', 'share' => true, 'approve' => true, 'delete' => true];
        }
        $node = (int) $d['node_id'];
        $owner = (int) $d['owner_id'] === $uid;
        $p = $none;
        $p['view'] = $owner || $acl->canNode('com_document.documents.view', $node);
        $p['edit'] = $owner || $acl->canNode('com_document.documents.edit', $node);
        $p['share'] = $owner || $acl->canNode('com_document.documents.edit', $node);
        $p['approve'] = $acl->canNode('com_document.documents.approve', $node);
        $p['delete'] = $owner || $acl->canNode('com_document.documents.delete', $node);
        foreach (Repo::all('SELECT * FROM com_document_acl WHERE document_id = ?', [$d['id']]) as $a) {
            if (Access::matches($a, $uid)) {
                $p['view'] = true;
                $p['edit'] = $p['edit'] || (bool) $a['can_edit'];
                $p['share'] = $p['share'] || (bool) $a['can_share'];
                $p['approve'] = $p['approve'] || (bool) $a['can_approve'];
            }
        }
        // tai lieu da duyet: public = moi nguoi dung dang nhap; internal = thanh vien don vi so huu (va don vi cha)
        if (!$p['view'] && $d['status'] === 'approved') {
            if ($d['confidentiality'] === 'public' || ($d['confidentiality'] === 'internal' && Access::inNodeTree($uid, $node))) {
                $p['view'] = true;
            }
        }
        if (!$p['view']) {
            return $none;
        }
        if ($d['status'] === 'archived') {
            $p['edit'] = false;
        }
        return $p;
    }

    /** Dieu kien SQL danh sach tai lieu xem duoc (alias t). @return array{0:string,1:array} */
    public static function visibleSql(int $uid): array
    {
        $acl = di('acl');
        if ($acl->isSuper()) {
            return ['1=1', []];
        }
        $or = ['t.owner_id = ?'];
        $bind = [$uid];
        [$sw, $sb] = $acl->scopeSql('com_document.documents.view', 't.node_id');
        $or[] = "($sw)";
        $bind = array_merge($bind, $sb);
        $or[] = "(t.status = 'approved' AND t.confidentiality = 'public')";
        $nodes = Access::context($uid)['nodes'];
        if ($nodes) {
            [$ph, $nb] = Repo::in($nodes);
            $or[] = "(t.status = 'approved' AND t.confidentiality = 'internal' AND t.node_id IN ($ph))";
            $bind = array_merge($bind, $nb);
        }
        [$ae, $ab] = Access::aclExists('com_document_acl', 'document_id', 't', $uid);
        $or[] = $ae;
        return ['(' . implode(' OR ', $or) . ')', array_merge($bind, $ab)];
    }

    /** Quyen tren tai lieu cua mot phien ban (dung cho tep dinh kem). */
    public static function forVersion(int $versionId, int $uid, string $need): bool
    {
        $d = Repo::one('SELECT d.* FROM com_document_versions v JOIN com_document_documents d ON d.id = v.document_id AND d.deleted_at IS NULL WHERE v.id = ?', [$versionId]);
        return $d && self::perms($d, $uid)[$need];
    }

    public static function history(int $docId, string $action, ?int $versionId = null, ?string $comment = null, ?array $changes = null): void
    {
        Repo::insert('com_document_history', [
            'document_id' => $docId, 'version_id' => $versionId, 'action' => $action, 'user_id' => Repo::uid(),
            'comment' => $comment !== null ? mb_substr($comment, 0, 500) : null,
            'changes' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null, 'created_at' => Repo::now(),
        ], false, false);
    }

    /** Tao tai lieu + phien ban 1. @param array $upload phan tu cua $_FILES (tuy chon) */
    public static function create(array $d, ?array $upload = null): int
    {
        return Repo::tx(function () use ($d, $upload): int {
            if (empty($d['doc_no']) && Numbering::resolve('com_document.documents', (int) $d['node_id'])) {
                $d['doc_no'] = Numbering::next('com_document.documents', (int) $d['node_id']);
            }
            $body = (string) ($d['body'] ?? '');
            $note = (string) ($d['change_note'] ?? '');
            unset($d['body'], $d['change_note']);
            $d += ['status' => 'draft', 'owner_id' => Repo::uid(), 'version_count' => 0];
            $id = Repo::insert('com_document_documents', $d);
            self::history($id, 'create', null, $d['title']);
            self::addVersion($id, $d['title'], $body, $upload, $note ?: null);
            return $id;
        });
    }

    /** Them phien ban moi (khong sua phien ban cu). Tai lieu da duyet/dang xet duyet quay ve nhap. */
    public static function addVersion(int $docId, string $title, string $body, ?array $upload, ?string $note, string $action = 'version'): int
    {
        $doc = Repo::find('com_document_documents', $docId);
        $no = (int) Repo::val('SELECT COALESCE(MAX(version_no), 0) FROM com_document_versions WHERE document_id = ? FOR UPDATE', [$docId]) + 1;
        $vid = Repo::insert('com_document_versions', [
            'document_id' => $docId, 'version_no' => $no, 'title' => $title, 'body' => $body !== '' ? $body : null,
            'file_id' => null, 'change_note' => $note ? mb_substr($note, 0, 500) : null,
        ], true, false);
        if ($upload && (int) ($upload['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
            $fid = Files::store($upload, ['node_id' => (int) $doc['node_id'], 'visibility' => 'private', 'ref_type' => 'com_document_versions', 'ref_id' => $vid]);
            Repo::exec('UPDATE com_document_versions SET file_id = ? WHERE id = ?', [$fid, $vid]);
        }
        $upd = ['current_version_id' => $vid, 'version_count' => $no, 'title' => $title];
        if (in_array($doc['status'], ['approved', 'in_review'], true) && $no > 1) {
            $upd += ['status' => 'draft', 'reviewed_by' => null, 'reviewed_at' => null, 'submitted_at' => null];
        }
        Repo::update('com_document_documents', $docId, $upd);
        self::history($docId, $action, $vid, $note, $doc['title'] !== $title ? ['title' => [$doc['title'], $title]] : null);
        return $vid;
    }

    /** Khoi phuc phien ban cu = tao phien ban moi sao chep noi dung (giu nguyen tep). */
    public static function restoreVersion(int $docId, int $versionId): int
    {
        return Repo::tx(function () use ($docId, $versionId): int {
            $v = Repo::one('SELECT * FROM com_document_versions WHERE id = ? AND document_id = ?', [$versionId, $docId]);
            if (!$v) {
                throw new \RuntimeException(t('msg.not_found'));
            }
            $doc = Repo::find('com_document_documents', $docId);
            $note = t('dc.restored_from', ['n' => (string) $v['version_no']]);
            $vid = self::addVersion($docId, (string) $v['title'], (string) $v['body'], null, $note, 'restore_version');
            if ($v['file_id']) {
                $src = Repo::find('com_file_files', (int) $v['file_id'], true);
                if ($src) {
                    $copy = Files::storeContent((string) file_get_contents(Files::fullPath($src)), (string) $src['original_name'],
                        ['node_id' => (int) $doc['node_id'], 'visibility' => 'private', 'ref_type' => 'com_document_versions', 'ref_id' => $vid]);
                    Repo::exec('UPDATE com_document_versions SET file_id = ? WHERE id = ?', [$copy, $vid]);
                }
            }
            return $vid;
        });
    }

    public static function setStatus(array $doc, string $to, string $comment = ''): void
    {
        $upd = ['status' => $to];
        $act = ['in_review' => 'submit', 'approved' => 'approve', 'archived' => 'archive', 'draft' => 'reopen'][$to];
        if ($to === 'in_review') {
            $upd += ['submitted_at' => Repo::now(), 'reviewed_by' => null, 'reviewed_at' => null, 'review_comment' => null];
        } elseif ($to === 'approved') {
            $upd += ['reviewed_by' => Repo::uid(), 'reviewed_at' => Repo::now(), 'review_comment' => $comment ?: null];
        } elseif ($to === 'draft') {
            $upd += ['review_comment' => $comment ?: null, 'reviewed_by' => Repo::uid(), 'reviewed_at' => Repo::now()];
            if ($doc['status'] === 'in_review') {
                $act = 'reject';
            }
        }
        Repo::tx(function () use ($doc, $upd, $act, $comment) {
            Repo::update('com_document_documents', $doc['id'], $upd);
            self::history((int) $doc['id'], $act, (int) $doc['current_version_id'], $comment ?: null, ['status' => [$doc['status'], $upd['status']]]);
        });
    }

    /** Nguoi co quyen duyet tai lieu (de thong bao): vai tro co quyen duyet trong pham vi node + nguoi/vai tro/don vi duoc chia se quyen duyet. @return int[] */
    public static function approvers(array $doc): array
    {
        $node = (int) $doc['node_id'];
        $ids = [];
        foreach (Repo::all("SELECT id FROM sys_acl_roles WHERE status = 'active' AND deleted_at IS NULL") as $r) {
            [$codes] = di('acl')->roleCodes((int) $r['id']);
            if (in_array('com_document.documents.approve', $codes, true)) {
                $ids = array_merge($ids, Approvers::candidates('role', (int) $r['id'], $node));
            }
        }
        foreach (Repo::all('SELECT subject_type, subject_id FROM com_document_acl WHERE document_id = ? AND can_approve = 1', [$doc['id']]) as $a) {
            $ids = array_merge($ids, Approvers::candidates($a['subject_type'], (int) $a['subject_id'], $node));
        }
        return array_values(array_diff(array_unique($ids), [(int) Repo::uid(), (int) $doc['owner_id']]));
    }
}
