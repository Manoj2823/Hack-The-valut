<?php


session_start();
header('Content-Type: application/json');

require_once 'db_config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'start':
        $name   = trim(substr($_POST['name'] ?? 'Agent', 0, 40));
        $name   = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $sessId = session_id();
        $db     = getDB();

        
        $stmt = $db->prepare("SELECT * FROM game_sessions WHERE session_id = ? AND status = 'active'");
        $stmt->execute([$sessId]);
        $existing = $stmt->fetch();

        if ($existing) {
            echo json_encode([
                'ok'            => true,
                'resumed'       => true,
                'attempts_left' => $existing['attempts_left'],
                'player_name'   => $existing['player_name'],
            ]);
            break;
        }

        
        $code = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        
        $db->prepare("DELETE FROM game_sessions WHERE session_id = ?")->execute([$sessId]);

        
        $db->prepare(
            "INSERT INTO game_sessions (session_id, secret_code, attempts_left, player_name)
             VALUES (?, ?, 10, ?)"
        )->execute([$sessId, $code, $name]);

        echo json_encode([
            'ok'            => true,
            'resumed'       => false,
            'attempts_left' => 10,
            'player_name'   => $name,
        ]);
        break;

    
    case 'guess':
        $guess  = $_POST['guess'] ?? '';
        $sessId = session_id();
        $db     = getDB();

     
        if (!preg_match('/^\d{4}$/', $guess)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid guess — 4 digits required.']);
            break;
        }

        
        $stmt = $db->prepare("SELECT * FROM game_sessions WHERE session_id = ? AND status = 'active'");
        $stmt->execute([$sessId]);
        $session = $stmt->fetch();

        if (!$session) {
            echo json_encode(['ok' => false, 'error' => 'No active game. Start a new game first.']);
            break;
        }

        $secret = $session['secret_code'];
        $attLeft = (int)$session['attempts_left'] - 1;

      
        $feedback = [];
        for ($i = 0; $i < 4; $i++) {
            if ($guess[$i] === $secret[$i]) {
                $feedback[$i] = 'hot';          
            } elseif (str_contains($secret, $guess[$i])) {
                $feedback[$i] = 'warm';         
            } else {
                $feedback[$i] = 'cold';        
            }
        }

        $won  = ($guess === $secret);
        $lost = (!$won && $attLeft <= 0);

        if ($won) {
            $db->prepare("UPDATE game_sessions SET status='won', attempts_left=? WHERE session_id=?")
               ->execute([$attLeft, $sessId]);

           
            $elapsed = (int)(microtime(true) - strtotime($session['started_at']));

           
            $db->prepare(
                "INSERT INTO leaderboard (player_name, attempts, time_secs)
                 VALUES (?, ?, ?)"
            )->execute([$session['player_name'], 10 - $attLeft, max(1, $elapsed)]);

        } elseif ($lost) {
            $db->prepare("UPDATE game_sessions SET status='lost', attempts_left=0 WHERE session_id=?")
               ->execute([$sessId]);
        } else {
            $db->prepare("UPDATE game_sessions SET attempts_left=? WHERE session_id=?")
               ->execute([$attLeft, $sessId]);
        }

        $response = [
            'ok'            => true,
            'feedback'      => $feedback,
            'attempts_left' => max(0, $attLeft),
            'won'           => $won,
            'lost'          => $lost,
        ];

        if ($won || $lost) {
            $response['secret'] = $secret;
        }

        echo json_encode($response);
        break;

   
    case 'leaderboard':
        $db = getDB();
        $rows = $db->query(
            "SELECT player_name, attempts, time_secs, cracked_at
             FROM leaderboard
             ORDER BY attempts ASC, time_secs ASC
             LIMIT 10"
        )->fetchAll();

        echo json_encode(['ok' => true, 'rows' => $rows]);
        break;

    
    case 'reset':
        $db = getDB();
        $db->prepare("DELETE FROM game_sessions WHERE session_id = ?")
           ->execute([session_id()]);
        session_regenerate_id(true);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action.']);
}
