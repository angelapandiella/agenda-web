<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$error  = '';

// Crear tarea
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title       = trim($_POST['title']);
        $description = trim($_POST['description']);
        $task_date   = trim($_POST['task_date']);

        if (!$title) {
            $error = 'El título es obligatorio.';
        } else {
            $stmt = $db->prepare("INSERT INTO tasks (user_id, title, description, task_date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $title, $description, $task_date]);
            header('Location: dashboard.php');
            exit;
        }
    }

    if ($action === 'toggle') {
        $stmt = $db->prepare("UPDATE tasks SET status = 1 - status WHERE id = ? AND user_id = ?");
        $stmt->execute([$_POST['task_id'], $userId]);
        header('Location: dashboard.php');
        exit;
    }

    if ($action === 'delete') {
        $stmt = $db->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->execute([$_POST['task_id'], $userId]);
        header('Location: dashboard.php');
        exit;
    }

    if ($action === 'update') {
        $title       = trim($_POST['title']);
        $description = trim($_POST['description']);
        $task_date   = trim($_POST['task_date']);
        $taskId      = (int)$_POST['task_id'];

        if ($title) {
            $stmt = $db->prepare("UPDATE tasks SET title = ?, description = ?, task_date = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$title, $description, $task_date, $taskId, $userId]);
        }
        header('Location: dashboard.php');
        exit;
    }
}

// Obtener tareas
$stmt = $db->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY task_date ASC");
$stmt->execute([$userId]);
$tasks = $stmt->fetchAll();

// Tarea a editar
$editTask = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['edit'], $userId]);
    $editTask = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
</head>
<body>
    <h2>Bienvenido, <?= htmlspecialchars($_SESSION['username']) ?> 👋</h2>
    <a href="logout.php">Cerrar sesión</a>

    <hr>

    <?php if ($editTask): ?>
        <h3>Editar tarea</h3>
        <form method="POST">
            <input type="hidden" name="action"  value="update">
            <input type="hidden" name="task_id" value="<?= $editTask['id'] ?>">

            <label>Título:</label><br>
            <input type="text" name="title" value="<?= htmlspecialchars($editTask['title']) ?>"><br><br>

            <label>Descripción:</label><br>
            <textarea name="description"><?= htmlspecialchars($editTask['description']) ?></textarea><br><br>

            <label>Fecha:</label><br>
            <input type="date" name="task_date" value="<?= $editTask['task_date'] ?>"><br><br>

            <button type="submit">Guardar cambios</button>
            <a href="dashboard.php">Cancelar</a>
        </form>

    <?php else: ?>
        <h3>Nueva tarea</h3>

        <?php if ($error): ?>
            <p style="color:red"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action" value="create">

            <label>Título:</label><br>
            <input type="text" name="title"><br><br>

            <label>Descripción:</label><br>
            <textarea name="description"></textarea><br><br>

            <label>Fecha:</label><br>
            <input type="date" name="task_date"><br><br>

            <button type="submit">Añadir tarea</button>
        </form>
    <?php endif; ?>

    <hr>
    <h3>Mis tareas</h3>

    <?php if (empty($tasks)): ?>
        <p>No tienes tareas todavía.</p>
    <?php else: ?>
        <?php foreach ($tasks as $task): ?>
            <div>
                <strong><?= htmlspecialchars($task['title']) ?></strong>
                <span> — <?= $task['status'] ? '✅ Completada' : '⏳ Pendiente' ?></span><br>
                <small><?= htmlspecialchars($task['description']) ?></small><br>
                <small>📅 <?= $task['task_date'] ?></small><br><br>

                <!-- Completar / Desmarcar -->
                <form method="POST" style="display:inline">
                    <input type="hidden" name="action"  value="toggle">
                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                    <button type="submit">
                        <?= $task['status'] ? 'Desmarcar' : 'Completar' ?>
                    </button>
                </form>

                <!-- Editar -->
                <a href="?edit=<?= $task['id'] ?>">
                    <button>Editar</button>
                </a>

                <!-- Eliminar -->
                <form method="POST" style="display:inline" onsubmit="return confirm('¿Seguro que quieres eliminar esta tarea?')">
                    <input type="hidden" name="action"  value="delete">
                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                    <button type="submit">Eliminar</button>
                </form>
            </div>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>