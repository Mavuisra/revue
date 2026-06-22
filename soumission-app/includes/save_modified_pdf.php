<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = json_decode(file_get_contents("php://input"), true);
    
    if (isset($input["error"])) {
        error_log("Erreur JavaScript PDF: " . $input["error"]);
        exit;
    }
    
    if (isset($input["pdf_base64"]) && isset($input["output_path"])) {
        $pdfData = base64_decode($input["pdf_base64"]);
        file_put_contents($input["output_path"], $pdfData);
        echo json_encode(["success" => true]);
    }
}
?>