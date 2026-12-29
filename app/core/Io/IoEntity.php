<?php
declare(strict_types=1);

namespace App\Core\Io;

/**
 * Mot doi tuong du lieu co the nhap/xuat (dang ky o app/config/entities.php).
 * Moi dong nhap deu di qua check() (xac thuc nghiep vu + pham vi quyen) truoc khi insert()/update().
 */
abstract class IoEntity
{
    /** Khoa ngan gon, vd 'sys_org.nodes' */
    abstract public function key(): string;

    /** Khoa dich ten doi tuong */
    abstract public function labelKey(): string;

    /** Tien to ma quyen cua chuc nang nghiep vu (module.function): .view xuat, .add / .edit nhap */
    abstract public function permBase(): string;

    /**
     * @return array<string,array{label:string,type:string,required?:bool,max?:int,enum?:array<string,string>,sample?:string,import?:bool,export?:bool}>
     *   type: text | number | date | bool | enum. enum: gia tri => khoa dich
     */
    abstract public function columns(): array;

    /** Cot dinh danh duy nhat (khoa tu nhien) dung de nhan biet dong da ton tai. */
    abstract public function naturalKey(): string;

    /** Du lieu xuat (da loc theo pham vi quyen cua nguoi dung hien tai). @return array<int,array<string,mixed>> */
    abstract public function load(array $filters, int $limit): array;

    /** Ban ghi hien co theo khoa tu nhien (ke ca da xoa mem: '_deleted' = true). null neu khong co. */
    abstract public function find(string $key): ?array;

    /** Nghiep vu: tra ve thong bao loi (da dich) hoac null. $ctx dung chung ca lan chay (pending, seen...). */
    abstract public function check(array $row, ?array $existing, string $action, array &$ctx): ?string;

    abstract public function insert(array $row): int;

    abstract public function update(array $existing, array $row): void;

    /** Bo loc xuat ho tro: [ten => khoa dich]. */
    public function filters(): array
    {
        return [];
    }

    public function canExport(): bool
    {
        return can($this->permBase() . '.view');
    }

    public function canImport(string $action): bool
    {
        return can($this->permBase() . ($action === 'insert' ? '.add' : '.edit'));
    }

    public function label(): string
    {
        return t($this->labelKey());
    }
}
