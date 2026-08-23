<?php

/**
 * Custom PHP script to check if the Pest/PHPUnit code coverage
 * generated in Clover XML format meets a minimum threshold.
 */

$cloverFile = $argv[1] ?? 'coverage.xml';
$minCoverage = isset($argv[2]) ? (float)$argv[2] : 80.0;

if (!file_exists($cloverFile)) {
    echo "❌ Error: Coverage report file '{$cloverFile}' not found.\n";
    exit(1);
}

$xml = simplexml_load_file($cloverFile);
if (!$xml) {
    echo "❌ Error: Failed to parse XML file '{$cloverFile}'.\n";
    exit(1);
}

// Locate the main metrics element under the <project> node
$metrics = $xml->xpath('//project/metrics');
if (empty($metrics)) {
    echo "❌ Error: Metrics tag not found under project in Clover XML.\n";
    exit(1);
}

$metric = $metrics[0];
$statements = (float)$metric['statements'];
$coveredStatements = (float)$metric['coveredstatements'];

if ($statements === 0.0) {
    echo "⚠️ Warning: No statements found in the coverage report. Assuming 100% coverage.\n";
    $coverage = 100.0;
} else {
    $coverage = ($coveredStatements / $statements) * 100;
}

echo "\n========================================\n";
echo "       CODE COVERAGE CHECKER\n";
echo "========================================\n";
echo "  Report File:        {$cloverFile}\n";
echo "  Total Statements:   {$statements}\n";
echo "  Covered Statements: {$coveredStatements}\n";
echo "  Actual Coverage:    " . number_format($coverage, 2) . "%\n";
echo "  Required Minimum:   " . number_format($minCoverage, 2) . "%\n";
echo "========================================\n";

if ($coverage < $minCoverage) {
    echo "❌ REJECTED: Code coverage is below the required threshold of {$minCoverage}%!\n\n";
    exit(1);
}

echo "✅ APPROVED: Code coverage meets the threshold.\n\n";
exit(0);
