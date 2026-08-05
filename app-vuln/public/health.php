<?php
// Liveness/readiness probe target for Kubernetes (Task 2).
header('Content-Type: application/json');
echo json_encode(['status' => 'ok', 'ts' => time()]);
