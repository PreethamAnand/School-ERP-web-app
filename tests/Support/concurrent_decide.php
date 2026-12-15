<?php

declare(strict_types=1);

use App\Enums\DecisionType;
use App\Models\CorrectionRequest;
use App\Models\User;
use App\Services\CorrectionDecisionService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $requestId, $principalId, $decisionValue, $readyFile, $barrierFile] = $argv;

file_put_contents($readyFile, 'ready');

$deadline = microtime(true) + 15.0;
while (! file_exists($barrierFile)) {
    if (microtime(true) > $deadline) {
        fwrite(STDERR, "Timed out waiting for concurrency barrier.\n");
        exit(1);
    }
    usleep(500);
}

$request = CorrectionRequest::query()->findOrFail((int) $requestId);
$principal = User::query()->findOrFail((int) $principalId);
$decision = DecisionType::from($decisionValue);

$result = app(CorrectionDecisionService::class)->decide(
    $request,
    $principal,
    $decision,
    "Concurrent {$decisionValue}",
);

echo json_encode([
    'status' => $result->status,
    'message' => $result->message,
], JSON_THROW_ON_ERROR);
