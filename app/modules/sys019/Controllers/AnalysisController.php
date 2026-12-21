<?php
declare(strict_types=1);

namespace App\Modules\Sys019\Controllers;

use App\Core\Ai\Ai;
use App\Core\Ai\AiException;
use App\Core\Ai\Forecast;
use App\Core\BaseController;
use App\Core\Report\Report;

/** Phan tich & du bao nghiep vu theo thang (thong ke offline; co the nho LLM dien giai bang chu). */
class AnalysisController extends BaseController
{
    protected string $permFunc = 'analysis';

    public function indexAction()
    {
        $uid = (int) di('auth')->id();
        $dsList = Forecast::datasets();
        $in = $this->request->isPost() ? $this->request->getPost() : $this->request->getQuery();
        $ds = (string) ($in['ds'] ?? '');
        if (!isset($dsList[$ds])) {
            $ds = (string) array_key_first($dsList);
        }
        $measure = (string) ($in['measure'] ?? 'count');
        if ($ds !== '' && $measure !== 'count' && !in_array(substr($measure, 4), $dsList[$ds]['nums'] ?? [], true)) {
            $measure = 'count';
        }
        $months = max(6, min(60, (int) ($in['months'] ?? 18)));
        $horizon = max(1, min(12, (int) ($in['horizon'] ?? 3)));
        $method = in_array($in['method'] ?? 'auto', ['auto', 'linear', 'ma', 'holt', 'seasonal'], true) ? (string) ($in['method'] ?? 'auto') : 'auto';
        $fc = null;
        $err = null;
        $text = null;
        $textErr = null;
        $models = Ai::modelsFor($uid);
        if ($ds !== '' && ($this->request->getQuery('go') !== null || $this->request->isPost())) {
            try {
                $s = Forecast::series($ds, $measure, $months, $uid);
                $fc = Forecast::run($s['labels'], $s['values'], $horizon, $method);
                $t0 = microtime(true);
                $mdl = Ai::pickModel($uid, (int) ($in['model'] ?? 0));
                if ($this->request->isPost() && !empty($in['explain']) && $mdl) {
                    if ($mdl['provider'] === 'builtin') {
                        $text = null; // dien giai noi bo nam trong view
                    } else {
                        $nums = array_map(fn($l, $v) => $l . '=' . round($v, 2), $s['labels'], $s['values']);
                        $fnums = array_map(fn($l, $v) => $l . '=' . round($v), $fc['flabels'], $fc['forecast']);
                        $prompt = 'Dataset: ' . t(Report::datasets()[$ds]['label']) . '; measure: ' . $measure . "\nMonthly actuals: " . implode(', ', $nums) . "\nForecast (" . $fc['method'] . '): ' . implode(', ', $fnums)
                            . "\nTrend per month: " . round($fc['trend'], 2) . '; growth first-vs-second half: ' . $fc['growth'] . '%; anomalies: ' . json_encode($fc['anomalies']);
                        try {
                            $r = Ai::call($uid, $mdl, 'analysis', [['role' => 'system', 'content' => 'You are a business analyst. Explain the trend, the forecast and any anomalies in 4-6 short sentences for a manager, in ' . (['vi' => 'Vietnamese', 'en' => 'English', 'zh-TW' => 'Traditional Chinese'][di('lang')->code()] ?? 'English') . '. Use only the numbers given; do not invent causes.'], ['role' => 'user', 'content' => $prompt]], ['max_tokens' => 500]);
                            $text = $r['text'];
                        } catch (\Throwable $e) {
                            $textErr = Ai::errText($e);
                        }
                    }
                }
                if ($mdl && $mdl['provider'] === 'builtin') {
                    Ai::logBuiltin($uid, $mdl, 'analysis', (int) round((microtime(true) - $t0) * 1000), $ds . ':' . $measure, 'forecast');
                }
            } catch (AiException $e) {
                $err = Ai::errText($e);
            } catch (\Throwable $e) {
                error_log('[sys019] ' . $e->getMessage());
                $err = t('rpt.err.run');
            }
        }
        $this->render('sys019/analysis/index', ['title' => t('menu.ai_analysis'), 'dsList' => $dsList, 'ds' => $ds, 'measure' => $measure, 'months' => $months, 'horizon' => $horizon, 'method' => $method,
            'fc' => $fc, 'err' => $err, 'text' => $text, 'textErr' => $textErr, 'models' => $models, 'model' => (int) ($in['model'] ?? 0), 'datasets' => Report::datasets()]);
    }
}
