<?php
session_start();
require_once '../../database.php';
require_once '../../notifications.php';

header('Content-Type: text/html');

// Fonction de réponse normalisée
function sendResponse($success, $message = '', $data = []) {
    http_response_code($success ? 200 : 400);
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

try {
    // Validation de session
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Session invalide. Veuillez vous vous reconnecter.");
    }

    // Validation du rôle
    $stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ? AND est_supprime = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['role'] !== 'agent') {
        throw new Exception("Accès non autorisé.");
    }

    // Requête optimisée avec prévention des injections SQL
    $query = "
        SELECT 
            n.id,
            n.objet,
            n.message,
            n.est_lue,
            n.date_creation,
            u.nom as expediteur,
            u.email as email_expediteur,
            TIMESTAMPDIFF(MINUTE, n.date_creation, NOW()) as minutes_ago
        FROM notifications n
        JOIN utilisateurs u ON n.sender_id = u.id
        WHERE n.user_id = ? AND n.est_supprimee = 0
        ORDER BY n.est_lue ASC, n.date_creation DESC
        LIMIT 50
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();

    if (empty($notifications)) {
        echo '<div class="text-center py-8">
                <i class="fas fa-bell-slash text-4xl text-gray-300 mb-2"></i>
                <p class="text-gray-500">Aucune notification disponible</p>
              </div>';
        exit;
    }

    // Génération du HTML
    $html = '';
    foreach ($notifications as $notification) {
        $isUnread = !$notification['est_lue'];
        $timeAgo = $notification['minutes_ago'] < 60 
            ? $notification['minutes_ago'] . ' min' 
            : floor($notification['minutes_ago'] / 60) . ' h';
        
        $html .= '
        <div class="border rounded-lg mb-3 overflow-hidden transition-all duration-200 ' . ($isUnread ? 'border-blue-300 bg-blue-50' : 'border-gray-200') . '">
            <div class="p-4">
                <div class="flex justify-between items-start">
                    <div class="flex-1">
                        <div class="flex items-center mb-1">
                            <h3 class="font-bold ' . ($isUnread ? 'text-blue-700' : 'text-gray-700') . '">
                                ' . htmlspecialchars($notification['objet']) . '
                            </h3>
                            <span class="ml-2 text-xs px-2 py-1 rounded-full ' . ($isUnread ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') . '">
                                ' . $timeAgo . '
                            </span>
                        </div>
                        
                        <p class="text-sm text-gray-500 mb-2">
                            <i class="fas fa-user mr-1"></i>' . htmlspecialchars($notification['expediteur']) . '
                            <span class="mx-2">•</span>
                            ' . htmlspecialchars($notification['email_expediteur']) . '
                        </p>
                        
                        <div class="mt-2 p-3 bg-white rounded border border-gray-100">
                            <p class="whitespace-pre-line text-gray-800">' . nl2br(htmlspecialchars($notification['message'])) . '</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-3 flex justify-end space-x-2">
                    ' . ($isUnread ? '
                    <button onclick="markNotificationAsRead(' . $notification['id'] . ')" 
                            class="px-3 py-1 bg-blue-600 text-white rounded text-sm hover:bg-blue-700 transition">
                        <i class="fas fa-check-circle mr-1"></i>Marquer comme lue
                    </button>' : '') . '
                    
                    ' . (strpos($notification['objet'], 'Demande de réservation') !== false ? '
                    <button onclick="confirmReservation(' . $notification['id'] . ')" 
                            class="px-3 py-1 bg-green-600 text-white rounded text-sm hover:bg-green-700 transition">
                        <i class="fas fa-check mr-1"></i>Confirmer
                    </button>' : '') . '
                    
                    <button onclick="deleteNotification(' . $notification['id'] . ')" 
                            class="px-3 py-1 bg-red-600 text-white rounded text-sm hover:bg-red-700 transition">
                        <i class="fas fa-trash-alt mr-1"></i>Supprimer
                    </button>
                </div>
            </div>
        </div>';
    }

    echo $html;

} catch (Exception $e) {
    error_log('[refresh_notifications] Erreur : ' . $e->getMessage());
    echo '
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-4">
        <div class="flex">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-circle text-red-500 mt-1"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-red-700">
                    ' . htmlspecialchars($e->getMessage()) . '
                </p>
            </div>
        </div>
    </div>';
}
?>