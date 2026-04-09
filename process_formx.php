<?php

// PlanFix account configuration
$planfix_domain = 'you-company.planfix.ru';


//  https://you-company.planfix.ru/webhook/json/....
$webhook_url = '...';

// для for debug
// $webhook_url = 'https://webhook.site/ ...';



// Function to return HTMX-compatible response
function returnHtmxResponse($success, $message) {
    $class = $success ? 'success' : 'error';
    echo "<div style='text-align: center;'>";
    echo "<div class='$class'>$message</div>";
    echo "<a href='#' onclick='location.reload()' style='display: inline-block; margin-top: 1rem;'>↻</a>";
    echo "</div>";
    exit;
}

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $comment = filter_input(INPUT_POST, 'comment', FILTER_SANITIZE_STRING);
    $project = filter_input(INPUT_POST, 'project', FILTER_SANITIZE_STRING);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);

    // Basic validation
    if ($amount === false || $comment === false || $project === false || $phone === false || $name === false) {
        returnHtmxResponse(false, "Неправильные данные");
    }

    // Prepare data for API
    $data = [
        'amount' => $amount,
        'comment' => $comment,
        'project' => $project,
        'name' => $name,
        'phone' => $phone
    ];


    // Initialize cURL session
    $ch = curl_init($webhook_url);

    // Set cURL options
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);

    // Execute cURL request
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    // Close cURL session
    curl_close($ch);



    //Responce subject
    $rsubject = rawurlencode('Запрос на ' . $amount . '₽ от ' . $name);

    // Handle API response
    if ($http_code == 200) {
        $response_data = json_decode($response, true);
        if (isset($response_data['task'])) {
            returnHtmxResponse(true, '<a href="mailto:task+' . $response_data['task'] . '@' . $planfix_domain . '?subject=' . $rsubject . '&body=' . rawurlencode('Я отправил запрос по деньгам, нужно к дате ...') . '">Отправить письмо для подтверждения/ускорения заявки № ' . $response_data['task'] .  '</a>');
        } else {
            returnHtmxResponse(true, "Что-то пошло не так");
        }
    } else {
        returnHtmxResponse(false, "Возникла ошибка");
    }
} else {
    returnHtmxResponse(false, "Invalid request method");
}
?>
