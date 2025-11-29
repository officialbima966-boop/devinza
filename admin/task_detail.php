<?php
session_start();
require_once "../inc/koneksi.php";

// Cek login
if (!isset($_SESSION['admin'])) {
    header("Location: ../auth/login.php");
    exit;
}

$admin = $_SESSION['admin'];

// Get task ID from URL
$taskId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($taskId === 0) {
    echo "<script>alert('Task ID tidak valid'); window.location.href='tasks.php';</script>";
    exit;
}

// Get task details
$query = $mysqli->query("SELECT * FROM tasks WHERE id = $taskId");

if ($query->num_rows === 0) {
    echo "<script>alert('Tugas dengan ID $taskId tidak ditemukan'); window.location.href='tasks.php';</script>";
    exit;
}

$task = $query->fetch_assoc();

// Cek permission
$assignedUsers = explode(',', $task['assigned_users']);
if ($task['created_by'] != $admin && !in_array($admin, $assignedUsers)) {
    echo "<script>alert('Anda tidak memiliki akses ke tugas ini'); window.location.href='tasks.php';</script>";
    exit;
}

// Validasi progress
$task['progress'] = (int)$task['progress'];
if ($task['progress'] < 0 || $task['progress'] > 100) {
    $task['progress'] = 0;
}

// Get subtasks
$subtasksQuery = $mysqli->query("SELECT * FROM task_subtasks WHERE task_id = $taskId ORDER BY created_at ASC");
$subtasksArray = [];
while ($row = $subtasksQuery->fetch_assoc()) {
    $subtasksArray[] = $row;
}

// Get comments
$commentsQuery = $mysqli->query("SELECT * FROM task_comments WHERE task_id = $taskId ORDER BY created_at DESC");
$commentsArray = [];
while ($row = $commentsQuery->fetch_assoc()) {
    $commentsArray[] = $row;
}

// Get all users for assignment dropdown
$usersQuery = "SELECT * FROM users ORDER BY username ASC";
$usersResult = $mysqli->query($usersQuery);

// Get current user info
$userQuery = $mysqli->query("SELECT * FROM users WHERE username = '$admin'");
$currentUser = $userQuery->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($task['title']); ?> | BM Garage</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/fontawesome/css/all.min.css" onerror="loadFallbackIcons()">
  
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      background: #f8f9fe;
      min-height: 100vh;
      padding-bottom: 90px;
    }

    header {
      background: linear-gradient(135deg, #4169E1, #1e3a8a);
      color: #fff;
      padding: 20px;
      position: relative;
      border-radius: 0 0 25px 25px;
      box-shadow: 0 4px 20px rgba(65, 105, 225, 0.2);
    }

    .header-content {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .back-btn {
      background: rgba(255, 255, 255, 0.25);
      border: none;
      color: white;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 1.1rem;
      transition: all 0.3s;
    }

    .back-btn:hover {
      background: rgba(255, 255, 255, 0.35);
    }

    .content {
      padding: 20px;
      margin-top: -15px;
    }

    .detail-card {
      background: white;
      border-radius: 18px;
      padding: 25px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.07);
      margin-bottom: 20px;
    }

    .task-title {
      font-size: 1.8rem;
      font-weight: 700;
      color: #1f2937;
      margin-bottom: 15px;
    }

    .task-category {
      display: inline-block;
      font-size: 0.75rem;
      color: #f59e0b;
      font-weight: 600;
      text-transform: capitalize;
      padding: 6px 12px;
      background: #fef3c7;
      border-radius: 20px;
      margin-bottom: 15px;
    }

    .task-category.sedang {
      color: #4169E1;
      background: #eff6ff;
    }

    .task-category.selesai {
      color: #10b981;
      background: #ecfdf5;
    }

    .progress-section {
      margin-bottom: 20px;
    }

    .progress-label {
      font-size: 0.9rem;
      color: #6b7280;
      font-weight: 500;
      margin-bottom: 10px;
      display: flex;
      justify-content: space-between;
    }

    .progress-bar-container {
      height: 10px;
      background: #e8ecf4;
      border-radius: 10px;
      overflow: hidden;
      cursor: pointer;
    }

    .progress-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #4169E1, #5b7ff5);
      border-radius: 10px;
      transition: width 0.3s ease;
    }

    .progress-input {
      width: 100%;
      margin-top: 10px;
      cursor: pointer;
    }

    .info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
      margin: 20px 0;
    }

    .info-item {
      padding: 15px;
      background: #f8faff;
      border-radius: 10px;
      border-left: 4px solid #4169E1;
    }

    .info-label {
      font-size: 0.75rem;
      color: #6b7280;
      font-weight: 600;
      margin-bottom: 5px;
      text-transform: uppercase;
    }

    .info-value {
      font-size: 0.95rem;
      color: #333;
      font-weight: 500;
    }

    .section-title {
      font-size: 1.1rem;
      font-weight: 700;
      color: #333;
      margin: 25px 0 15px 0;
      padding-bottom: 10px;
      border-bottom: 2px solid #4169E1;
    }

    .subtask-item {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 14px;
      background: #f8faff;
      border-radius: 8px;
      margin-bottom: 10px;
      transition: all 0.3s;
      cursor: pointer;
    }

    .subtask-item:hover {
      background: #eff6ff;
    }

    .subtask-checkbox {
      width: 22px;
      height: 22px;
      border-radius: 4px;
      border: 2px solid #ddd;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s;
      flex-shrink: 0;
      margin-top: 2px;
    }

    .subtask-checkbox:hover {
      border-color: #10b981;
      transform: scale(1.1);
    }

    .subtask-checkbox.checked {
      background: #10b981;
      border-color: #10b981;
      color: white;
    }

    .subtask-content {
      flex: 1;
    }

    .subtask-title {
      font-size: 0.95rem;
      color: #333;
      margin-bottom: 4px;
      font-weight: 500;
    }

    .subtask-title.completed {
      text-decoration: line-through;
      color: #9ca3af;
    }

    .subtask-meta {
      font-size: 0.8rem;
      color: #6b7280;
      font-style: italic;
    }

    .comment-item {
      background: #f8faff;
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 12px;
      border-left: 4px solid #4169E1;
    }

    .comment-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
    }

    .comment-username {
      font-weight: 600;
      color: #4169E1;
      font-size: 0.9rem;
    }

    .comment-time {
      font-size: 0.75rem;
      color: #9ca3af;
    }

    .comment-text {
      color: #333;
      font-size: 0.9rem;
      line-height: 1.5;
    }

    .comment-form {
      display: flex;
      gap: 10px;
      margin-top: 15px;
    }

    .comment-form input {
      flex: 1;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 0.9rem;
      font-family: 'Poppins', sans-serif;
    }

    .comment-form input:focus {
      outline: none;
      border-color: #4169E1;
      box-shadow: 0 0 0 3px rgba(65, 105, 225, 0.1);
    }

    .comment-form button {
      padding: 12px 20px;
      background: #4169E1;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s;
    }

    .comment-form button:hover {
      background: #1e3a8a;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(65, 105, 225, 0.3);
    }

    .attachments-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
      gap: 10px;
      margin-top: 15px;
    }

    .attachment-item {
      position: relative;
      border-radius: 8px;
      overflow: hidden;
      background: #f3f4f6;
      padding: 10px;
      text-align: center;
      cursor: pointer;
      transition: transform 0.2s;
    }

    .attachment-item:hover {
      transform: scale(1.05);
    }

    .attachment-image {
      width: 100%;
      height: 100px;
      object-fit: cover;
      border-radius: 6px;
    }

    .attachment-file-icon {
      font-size: 2rem;
      color: #6b7280;
      margin-bottom: 5px;
    }

    .attachment-file-name {
      font-size: 0.75rem;
      color: #333;
      word-break: break-all;
    }

    .no-data {
      padding: 20px;
      text-align: center;
      color: #9ca3af;
      font-style: italic;
    }

    .bottom-nav {
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      background: #ffffff;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 5px;
      width: auto;
      max-width: 90%;
      padding: 8px;
      border-radius: 50px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      z-index: 100;
    }

    .bottom-nav a {
      text-align: center;
      color: #9ca3af;
      text-decoration: none;
      font-weight: 500;
      border-radius: 25px;
      padding: 11px 20px;
      font-size: 15px;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      white-space: nowrap;
    }

    .bottom-nav a i {
      font-size: 17px;
    }

    .bottom-nav a.active {
      background: #4169E1;
      color: #fff;
    }

    .bottom-nav a:not(.active):hover {
      color: #4169E1;
      background: #f3f4f6;
    }

    .btn-delete {
      padding: 12px 20px;
      background: #ef4444;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      margin-top: 20px;
      width: 100%;
      transition: all 0.3s;
    }

    .btn-delete:hover {
      background: #dc2626;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
    }

    .add-subtask-form {
      display: flex;
      gap: 10px;
      margin-top: 15px;
    }

    .add-subtask-form input {
      flex: 1;
      padding: 10px 12px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 0.9rem;
      font-family: 'Poppins', sans-serif;
    }

    .add-subtask-form select {
      padding: 10px 12px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 0.9rem;
      background: white;
      min-width: 120px;
      font-family: 'Poppins', sans-serif;
    }

    .add-subtask-form button {
      padding: 10px 15px;
      background: #4169E1;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s;
    }

    .add-subtask-form button:hover {
      background: #1e3a8a;
    }

    .note-section {
      background: #f0f9ff;
      padding: 15px;
      border-radius: 10px;
      border-left: 4px solid #0369a1;
      margin: 20px 0;
    }

    .note-title {
      font-weight: 600;
      color: #0369a1;
      font-size: 0.9rem;
      margin-bottom: 8px;
    }

    .note-content {
      color: #333;
      line-height: 1.6;
      font-size: 0.95rem;
    }

    .fa-fallback {
      display: inline-block;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      font-weight: 900;
      font-style: normal;
      margin-right: 5px;
    }
  </style>
</head>
<body>

  <header>
    <div class="header-content">
      <button class="back-btn" onclick="window.location.href='tasks.php'">
        <i class="fas fa-arrow-left"></i>
        <span class="fa-fallback">⬅️</span>
      </button>
      <div style="font-size: 1.4rem; font-weight: 600;">Detail Tugas</div>
    </div>
  </header>

  <div class="content">
    <!-- Task Detail Card -->
    <div class="detail-card">
      <span class="task-category <?php 
        echo ($task['status'] === 'progress') ? 'sedang' : (($task['status'] === 'completed') ? 'selesai' : '');
      ?>">
        <?php echo htmlspecialchars($task['category']); ?>
      </span>
      
      <h1 class="task-title"><?php echo htmlspecialchars($task['title']); ?></h1>

      <div class="progress-section">
        <div class="progress-label">
          <span>Progress</span>
          <span><?php echo $task['progress']; ?>%</span>
        </div>
        <div class="progress-bar-container">
          <div class="progress-bar-fill" style="width: <?php echo $task['progress']; ?>%"></div>
        </div>
        <input type="range" class="progress-input" id="progressSlider" min="0" max="100" value="<?php echo $task['progress']; ?>" 
               onchange="updateProgress(<?php echo $taskId; ?>, this.value)">
      </div>

      <div class="info-grid">
        <div class="info-item">
          <div class="info-label">📅 Tanggal Mulai</div>
          <div class="info-value"><?php echo date('d M Y', strtotime($task['start_date'])); ?></div>
        </div>

        <div class="info-item">
          <div class="info-label">📅 Tanggal Selesai</div>
          <div class="info-value"><?php echo date('d M Y', strtotime($task['end_date'])); ?></div>
        </div>

        <div class="info-item">
          <div class="info-label">👥 Anggota Tim</div>
          <div class="info-value"><?php echo htmlspecialchars($task['assigned_users']); ?></div>
        </div>

        <div class="info-item">
          <div class="info-label">⏱️ Status</div>
          <div class="info-value"><?php echo ucfirst(htmlspecialchars($task['status'])); ?></div>
        </div>
      </div>

      <?php if (!empty($task['note'])): ?>
      <div class="note-section">
        <div class="note-title">📝 Catatan:</div>
        <div class="note-content"><?php echo nl2br(htmlspecialchars($task['note'])); ?></div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Subtasks Section -->
    <div class="detail-card">
      <h2 class="section-title">✅ Pekerjaan (<?php echo count($subtasksArray); ?>)</h2>
      
      <?php if (count($subtasksArray) > 0): ?>
        <?php foreach ($subtasksArray as $subtask): ?>
          <div class="subtask-item" onclick="toggleSubtask(<?php echo $subtask['id']; ?>, <?php echo $subtask['is_completed'] ? 'false' : 'true'; ?>, <?php echo $taskId; ?>)">
            <div class="subtask-checkbox <?php echo $subtask['is_completed'] ? 'checked' : ''; ?>">
              <?php if ($subtask['is_completed']): ?>
                <i class="fas fa-check"></i>
              <?php endif; ?>
            </div>
            <div class="subtask-content">
              <div class="subtask-title <?php echo $subtask['is_completed'] ? 'completed' : ''; ?>">
                <?php echo htmlspecialchars($subtask['title']); ?>
              </div>
              <?php if ($subtask['assigned_to']): ?>
                <div class="subtask-meta">👤 Ditugaskan ke: <?php echo htmlspecialchars($subtask['assigned_to']); ?></div>
              <?php endif; ?>
              <?php if ($subtask['completed_by'] && $subtask['is_completed']): ?>
                <div class="subtask-meta" style="color: #10b981;">✅ Diselesaikan oleh: <?php echo htmlspecialchars($subtask['completed_by']); ?> | <?php echo date('d M Y H:i', strtotime($subtask['completed_at'])); ?></div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="no-data">Belum ada pekerjaan</div>
      <?php endif; ?>

      <!-- Add New Subtask Form -->
      <div class="add-subtask-form">
        <input type="text" id="newSubtaskInput" placeholder="Tambah pekerjaan baru...">
        <select id="newSubtaskAssign">
          <option value="">Pilih teman...</option>
          <?php
          $usersResult->data_seek(0);
          while ($userRow = $usersResult->fetch_assoc()) {
              echo '<option value="'.$userRow['username'].'">'.$userRow['username'].'</option>';
          }
          ?>
        </select>
        <button type="button" onclick="addNewSubtask()">
          <i class="fas fa-plus"></i>
          <span class="fa-fallback">➕</span>
        </button>
      </div>
    </div>

    <!-- Attachments Section -->
    <?php if (!empty($task['attachments'])): ?>
    <div class="detail-card">
      <h2 class="section-title">📎 Lampiran</h2>
      <div class="attachments-grid">
        <?php 
        $attachments = explode(',', $task['attachments']);
        foreach ($attachments as $file):
          $file = trim($file);
          if (empty($file)) continue;
          $filePath = "../uploads/tasks/" . $file;
          $fileExt = strtolower(pathinfo($file, PATHINFO_EXTENSION));
          $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
        ?>
          <div class="attachment-item" onclick="window.open('<?php echo $filePath; ?>', '_blank')">
            <?php if ($isImage): ?>
              <img src="<?php echo $filePath; ?>" alt="<?php echo htmlspecialchars($file); ?>" class="attachment-image">
            <?php else: ?>
              <div>
                <div class="attachment-file-icon">📄</div>
                <div class="attachment-file-name"><?php echo htmlspecialchars(substr($file, 0, 20)); ?></div>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Comments Section -->
    <div class="detail-card">
      <h2 class="section-title">💬 Komentar (<?php echo count($commentsArray); ?>)</h2>
      
      <div id="commentsContainer">
        <?php if (count($commentsArray) > 0): ?>
          <?php foreach ($commentsArray as $comment): ?>
            <div class="comment-item">
              <div class="comment-header">
                <span class="comment-username"><?php echo htmlspecialchars($comment['username']); ?></span>
                <span class="comment-time"><?php echo date('d M Y H:i', strtotime($comment['created_at'])); ?></span>
              </div>
              <div class="comment-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="no-data">Belum ada komentar</div>
        <?php endif; ?>
      </div>

      <div class="comment-form">
        <input type="text" id="commentInput" placeholder="Tulis komentar...">
        <button onclick="addComment()">
          <i class="fas fa-paper-plane"></i>
          <span class="fa-fallback">✈️</span>
          Kirim
        </button>
      </div>
    </div>

    <button class="btn-delete" onclick="deleteTask()">
      <i class="fas fa-trash"></i>
      <span class="fa-fallback">🗑️</span>
      Hapus Tugas
    </button>
  </div>

  <div class="bottom-nav">
    <a href="dashboard.php">
      <i class="fas fa-house"></i>
      <span class="fa-fallback">🏠</span>
      <span>Home</span>
    </a>
    <a href="tasks.php" class="active">
      <i class="fas fa-list-check"></i>
      <span class="fa-fallback">✅</span>
      <span>Tasks</span>
    </a>
    <a href="users.php">
      <i class="fas fa-user-group"></i>
      <span class="fa-fallback">👥</span>
      <span>Users</span>
    </a>
    <a href="profile.php">
      <i class="fas fa-user"></i>
      <span class="fa-fallback">👤</span>
      <span>Profile</span>
    </a>
  </div>

  <script>
    const taskId = <?php echo $taskId; ?>;

    function updateProgress(taskId, progress) {
      progress = Math.max(0, Math.min(100, parseInt(progress)));
      
      const formData = new FormData();
      formData.append('action', 'update_progress');
      formData.append('taskId', taskId);
      formData.append('progress', progress);

      fetch('tasks.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          console.log('Progress updated to ' + progress + '%');
          location.reload();
        } else {
          alert('Gagal mengupdate progress');
        }
      })
      .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan');
      });
    }

    function toggleSubtask(subtaskId, isCompleted, taskId) {
      const formData = new FormData();
      formData.append('action', 'toggle_subtask');
      formData.append('subtaskId', subtaskId);
      formData.append('isCompleted', isCompleted ? 1 : 0);
      formData.append('taskId', taskId);

      fetch('tasks.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          location.reload();
        } else {
          alert('Gagal mengupdate subtask');
        }
      })
      .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan');
      });
    }

    function addNewSubtask() {
      const title = document.getElementById('newSubtaskInput').value;
      const assignedTo = document.getElementById('newSubtaskAssign').value;
      
      if (!title.trim()) {
        alert('Judul pekerjaan tidak boleh kosong');
        return;
      }

      const formData = new FormData();
      formData.append('action', 'add_subtask');
      formData.append('taskId', taskId);
      formData.append('title', title);
      formData.append('assignedTo', assignedTo);

      fetch('tasks.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          location.reload();
        } else {
          alert('Gagal menambahkan pekerjaan');
        }
      })
      .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan');
      });
    }

    function addComment() {
      const commentText = document.getElementById('commentInput').value;
      
      if (!commentText.trim()) {
        alert('Komentar tidak boleh kosong');
        return;
      }

      const formData = new FormData();
      formData.append('action', 'add_comment');
      formData.append('taskId', taskId);
      formData.append('comment', commentText);

      fetch('tasks.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          location.reload();
        } else {
          alert('Gagal menambah komentar');
        }
      })
      .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan');
      });
    }

    function deleteTask() {
      if (!confirm('Yakin ingin menghapus tugas ini? Semua subtask dan komentar akan ikut terhapus.')) {
        return;
      }

      const formData = new FormData();
      formData.append('action', 'delete_task');
      formData.append('taskId', taskId);

      fetch('tasks.php', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('Tugas berhasil dihapus');
          window.location.href = 'tasks.php';
        } else {
          alert('Gagal menghapus tugas');
        }
      })
      .catch(err => {       
        console.error(err);
        alert('Terjadi kesalahan');
      });
    }
  </script>
</body>
</html>