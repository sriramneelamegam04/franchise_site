<?php
header("Content-Type: application/json");
// Just tell client to delete token
echo json_encode(["success" => true, "message" => "Token invalidated (client must discard it)"]);
