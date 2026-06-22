<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: /membre/connexion');
    exit;
}

// Récupérer les webinaires et visioconférences
try {
    // Webinaires
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.username as organizer_name,
               COUNT(DISTINCT mp.user_id) as participant_count
        FROM meetings m
        JOIN users u ON m.organizer_id = u.id
        LEFT JOIN meeting_participants mp ON m.id = mp.meeting_id
        WHERE m.type = 'webinar'
        GROUP BY m.id
        ORDER BY m.start_time DESC
    ");
    $stmt->execute();
    $webinars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Visioconférences
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.username as organizer_name,
               COUNT(DISTINCT mp.user_id) as participant_count
        FROM meetings m
        JOIN users u ON m.organizer_id = u.id
        LEFT JOIN meeting_participants mp ON m.id = mp.meeting_id
        WHERE m.type = 'conference'
        GROUP BY m.id
        ORDER BY m.start_time DESC
    ");
    $stmt->execute();
    $conferences = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des réunions : " . $e->getMessage());
    $webinars = [];
    $conferences = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Section Héro -->
<div class="hero-section bg-primary text-white py-5 mb-4" style="margin-top: 60px;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-4 fw-bold mb-3">Webinaires & Visioconférences</h1>
                <p class="lead mb-0">Organisez et participez à des webinaires et visioconférences avec vos collègues et collaborateurs.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="/membre/tableau-de-bord" class="btn btn-outline-light btn-lg me-2">
                    <i class="bi bi-speedometer2"></i> Tableau de bord
                </a>
                <button type="button" class="btn btn-light btn-lg" data-bs-toggle="modal" data-bs-target="#newMeetingModal">
                    <i class="bi bi-plus-circle"></i> Nouvelle réunion
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <div class="row">
        <!-- Webinaires -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Webinaires</h5>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newMeetingModal" data-meeting-type="webinar">
                        <i class="bi bi-plus-circle"></i> Nouveau webinaire
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($webinars)): ?>
                        <p class="text-muted mb-0">Aucun webinaire prévu</p>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($webinars as $webinar): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($webinar['title']); ?></h6>
                                            <small class="text-muted">
                                                Organisé par <?php echo htmlspecialchars($webinar['organizer_name']); ?> |
                                                <?php echo $webinar['participant_count']; ?> participant(s) |
                                                <?php echo date('d/m/Y H:i', strtotime($webinar['start_time'])); ?>
                                            </small>
                                        </div>
                                        <div>
                                            <button class="btn btn-success btn-sm me-2" onclick="joinMeeting(<?php echo $webinar['id']; ?>, 'webinar')">
                                                <i class="bi bi-play-circle"></i> Rejoindre
                                            </button>
                                            <?php if ($webinar['organizer_id'] == $_SESSION['user_id']): ?>
                                                <button class="btn btn-danger btn-sm" onclick="deleteMeeting(<?php echo $webinar['id']; ?>)">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Visioconférences -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Visioconférences</h5>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newMeetingModal" data-meeting-type="conference">
                        <i class="bi bi-plus-circle"></i> Nouvelle visioconférence
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($conferences)): ?>
                        <p class="text-muted mb-0">Aucune visioconférence prévue</p>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($conferences as $conference): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($conference['title']); ?></h6>
                                            <small class="text-muted">
                                                Organisé par <?php echo htmlspecialchars($conference['organizer_name']); ?> |
                                                <?php echo $conference['participant_count']; ?> participant(s) |
                                                <?php echo date('d/m/Y H:i', strtotime($conference['start_time'])); ?>
                                            </small>
                                        </div>
                                        <div>
                                            <button class="btn btn-success btn-sm me-2" onclick="joinMeeting(<?php echo $conference['id']; ?>, 'conference')">
                                                <i class="bi bi-play-circle"></i> Rejoindre
                                            </button>
                                            <?php if ($conference['organizer_id'] == $_SESSION['user_id']): ?>
                                                <button class="btn btn-danger btn-sm" onclick="deleteMeeting(<?php echo $conference['id']; ?>)">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour nouvelle réunion -->
<div class="modal fade" id="newMeetingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nouvelle réunion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="newMeetingForm">
                    <input type="hidden" id="meeting_type" name="meeting_type">
                    <div class="mb-3">
                        <label for="title" class="form-label">Titre</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="start_time" class="form-label">Date et heure de début</label>
                        <input type="datetime-local" class="form-control" id="start_time" name="start_time" required>
                    </div>
                    <div class="mb-3">
                        <label for="duration" class="form-label">Durée (minutes)</label>
                        <input type="number" class="form-control" id="duration" name="duration" min="15" step="15" value="60" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Participants</label>
                        <div id="participants_list" class="list-group mb-2"></div>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addParticipant()">
                            <i class="bi bi-person-plus"></i> Ajouter un participant
                        </button>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" onclick="createMeeting()">Créer</button>
            </div>
        </div>
    </div>
</div>

<script>
// Gestion du type de réunion
document.querySelectorAll('[data-meeting-type]').forEach(button => {
    button.addEventListener('click', function() {
        document.getElementById('meeting_type').value = this.dataset.meetingType;
    });
});

// Fonction pour ajouter un participant
function addParticipant() {
    const participantsList = document.getElementById('participants_list');
    const participantDiv = document.createElement('div');
    participantDiv.className = 'list-group-item d-flex justify-content-between align-items-center';
    
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'form-control form-control-sm';
    searchInput.placeholder = 'Rechercher un utilisateur...';
    
    participantDiv.appendChild(searchInput);
    participantsList.appendChild(participantDiv);
}

// Fonction pour créer une réunion
async function createMeeting() {
    const form = document.getElementById('newMeetingForm');
    const formData = new FormData(form);
    
    try {
        const response = await fetch('/membre/creer-reunion', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Erreur lors de la création de la réunion');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
}

// Fonction pour rejoindre une réunion
function joinMeeting(meetingId, type) {
    window.location.href = `/membre/salle-reunion?id=${meetingId}&type=${type}`;
}

// Fonction pour supprimer une réunion
async function deleteMeeting(meetingId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette réunion ?')) {
        return;
    }
    
    try {
        const response = await fetch('/membre/supprimer-reunion', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ meeting_id: meetingId })
        });
        
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Erreur lors de la suppression de la réunion');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?> 