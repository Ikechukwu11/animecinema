<?php
header('Content-Type: application/json');

// No auth required – just invalidate token on client side
// Since we use stateless JWT, we simply respond with success
http_response_code(200);
echo json_encode(['message' => 'Logged out']);
