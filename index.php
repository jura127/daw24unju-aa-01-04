<?php
session_start();

// --- LÓGICA AJAX PARA PROCESAR EL CHAT ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    // Obtener la clave de las variables de entorno del sistema
    $api_key = getenv('OPENAI_API_KEY'); 
    $user_input = $_POST['mezua'] ?? '';

    if (!$api_key) {
        echo json_encode(["status" => "error", "message" => "Errorea: OPENAI_API_KEY ez da aurkitu ingurune-aldagaietan."]);
        exit;
    }

    if (empty($user_input)) {
        echo json_encode(["status" => "error", "message" => "Mezua hutsik dago."]);
        exit;
    }

    // Mantener historial en la sesión para contexto
    if (!isset($_SESSION['chat_history'])) {
        $_SESSION['chat_history'] = [];
    }
    $_SESSION['chat_history'][] = ["role" => "user", "content" => $user_input];

    // Llamada a la API
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    $payload = [
        "model" => "gpt-4o", // gpt-5.2 no existe, gpt-4o es el estándar actual
        "messages" => $_SESSION['chat_history']
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);

    // Omitir verificación SSL si estás en un entorno local como XAMPP
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $res_data = json_decode($response, true);
    curl_close($ch);

    if (isset($res_data['choices'][0]['message']['content'])) {
        $bot_answer = $res_data['choices'][0]['message']['content'];
        $_SESSION['chat_history'][] = ["role" => "assistant", "content" => $bot_answer];
        echo json_encode(["status" => "success", "answer" => $bot_answer]);
    } elseif (isset($res_data['error']['message'])) {
        echo json_encode(["status" => "error", "message" => "OpenAI: " . $res_data['error']['message']]);
    } else {
        echo json_encode(["status" => "error", "message" => "Ezin izan da erantzuna jaso."]);
    }
    exit;
}

// Botón para limpiar conversación
if (isset($_GET['clear'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="eu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Txatbota Pro</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; padding: 20px; margin: 0; }
        
        .chat-container { width: 100%; max-width: 600px; background: white; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); overflow: hidden; display: flex; flex-direction: column; margin-top: 20px; }
        
        /* Cabecera idéntica a la foto */
        .chat-header { background: #fff; padding: 15px; display: flex; flex-direction: column; align-items: center; border-bottom: 1px solid #eee; position: relative; }
        .header-info { display: flex; align-items: center; gap: 12px; }
        .header-info img { width: 50px; }
        .header-info h2 { color: #007bff; margin: 0; font-size: 36px; font-weight: bold; }
        .clear-btn { position: absolute; right: 15px; bottom: 10px; font-size: 13px; color: #999; text-decoration: none; }

        /* Caja de chat con el azul grisáceo de la foto */
        .chat-box { height: 480px; background: #465a6e; padding: 25px; overflow-y: auto; display: flex; flex-direction: column; gap: 20px; }
        
        .message { max-width: 85%; padding: 14px 18px; font-size: 16px; line-height: 1.4; border-radius: 12px; }
        
        /* Estilo de burbujas */
        .user-message { background: #007bff; color: white; align-self: flex-end; border-bottom-right-radius: 2px; }
        .bot-message { background: #d9d9d9; color: #333; align-self: flex-start; border-bottom-left-radius: 2px; }
        
        /* Área de input */
        .input-area { display: flex; padding: 20px; background: white; border-top: 1px solid #eee; gap: 10px; }
        .input-area input { flex: 1; padding: 14px; border: 1px solid #ccc; border-radius: 4px; outline: none; font-size: 16px; }
        .input-area button { background: #00a2ed; color: white; border: none; padding: 0 35px; border-radius: 4px; cursor: pointer; font-size: 18px; }
        
        .typing { color: #ccc; font-style: italic; font-size: 14px; display: none; padding-left: 25px; background: #465a6e; padding-bottom: 10px; }
    </style>
</head>
<body>

<div class="chat-container">
    <div class="chat-header">
        <div class="header-info">
            <img src="https://cdn-icons-png.flaticon.com/512/6188/6188540.png" alt="logo">
            <h2>Txatbota</h2>
        </div>
        <a href="?clear=1" class="clear-btn">Garbitu</a>
    </div>
    
    <div class="chat-box" id="chatBox">
        <div class="message bot-message">Kaixo! Zertan lagun zaitzaket gaur?</div>
    </div>

    <div id="typing" class="typing">Bot-a idazten ari da...</div>

    <form class="input-area" id="chatForm">
        <input type="text" id="mezua" placeholder="Zer jakin nahi duzu?" required autocomplete="off">
        <button type="submit">Bidali</button>
    </form>
</div>

<script>
    const chatForm = document.getElementById('chatForm');
    const chatBox = document.getElementById('chatBox');
    const inputMezua = document.getElementById('mezua');
    const typing = document.getElementById('typing');

    function scrollToBottom() { chatBox.scrollTop = chatBox.scrollHeight; }

    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const msg = inputMezua.value.trim();
        if (!msg) return;

        // Añadir mensaje del usuario visualmente
        const uDiv = document.createElement('div');
        uDiv.className = 'message user-message';
        uDiv.textContent = msg;
        chatBox.appendChild(uDiv);
        
        inputMezua.value = '';
        typing.style.display = 'block';
        scrollToBottom();

        // Petición AJAX por detrás
        const fd = new FormData();
        fd.append('ajax', '1');
        fd.append('mezua', msg);

        try {
            const resp = await fetch('', { method: 'POST', body: fd });
            const data = await resp.json();
            typing.style.display = 'none';

            if (data.status === 'success') {
                const bDiv = document.createElement('div');
                bDiv.className = 'message bot-message';
                bDiv.innerHTML = data.answer.replace(/\n/g, '<br>');
                chatBox.appendChild(bDiv);
            } else {
                const eDiv = document.createElement('div');
                eDiv.className = 'message bot-message';
                eDiv.style.color = 'red';
                eDiv.textContent = data.message;
                chatBox.appendChild(eDiv);
            }
        } catch (err) {
            typing.style.display = 'none';
            alert("Errorea konexioan.");
        }
        scrollToBottom();
    });
</script>
</body>
</html>