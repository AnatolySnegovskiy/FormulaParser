<?php

declare(strict_types=1);

$path = $argv[1] ?? 'coverage.xml';
if (!is_file($path) || !is_readable($path)) {
    fwrite(STDERR, "Coverage report is missing or unreadable: $path" . PHP_EOL);
    exit(1);
}

$report = simplexml_load_file($path, SimpleXMLElement::class, LIBXML_NONET);
if ($report === false || !isset($report->project->metrics)) {
    fwrite(STDERR, "Coverage report does not contain project metrics." . PHP_EOL);
    exit(1);
}

$metrics = $report->project->metrics;
$total = (int) $metrics['statements'];
$covered = (int) $metrics['coveredstatements'];
$percentage = $total > 0 ? $covered / $total * 100 : 0.0;
$summary = sprintf('Line coverage: %.2f%% (%d/%d)', $percentage, $covered, $total);

echo $summary . PHP_EOL;

$githubSummary = getenv('GITHUB_STEP_SUMMARY');
if ($githubSummary !== false && $githubSummary !== '') {
    file_put_contents($githubSummary, $summary . PHP_EOL, FILE_APPEND);
}

if ($total === 0 || $covered !== $total) {
    fwrite(STDERR, 'Expected 100% line coverage with at least one measured line.' . PHP_EOL);
    exit(1);
}
