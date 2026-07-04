<?php
session_start();

// 1. Check if the user is logged in.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Redirect admins to the admin dashboard, this page is for students only.
if ($_SESSION['user_type'] === 'admin') {
    header("Location: dashboard.php");
    exit();
}

include 'connection.php';

$current_user_id = $_SESSION['user_id'];

// 2. Fetch all modules and join with the current user's progress.
// A LEFT JOIN ensures all modules are shown, even if the user hasn't started them.
$query = "
    SELECT 
        m.module_id, 
        m.title, 
        m.description,
        m.file_path,
        COALESCE(up.status, 'not_started') as status,
        COALESCE(up.completion_percentage, 0.00) as completion_percentage
    FROM 
        Modules m
    LEFT JOIN 
        User_Progress up ON m.module_id = up.module_id AND up.user_id = ?
    ORDER BY 
        m.module_id ASC
";

$stmt = $connection->prepare($query);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$result = $stmt->get_result();
$modules = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$connection->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

<div class="container mx-auto p-4 md:p-8">

    <header class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">My Modules</h1>
            <p class="text-gray-500">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-semibold px-4 py-2 rounded-lg shadow transition">
                Logout
            </button>
        </form>
    </header>

    <main>
        <?php if (empty($modules)): ?>
            <div class="text-center bg-white p-10 rounded-lg shadow">
                <h2 class="text-xl font-semibold text-gray-700">No modules are available yet.</h2>
                <p class="text-gray-500">Please check back later!</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($modules as $module): ?>
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden flex flex-col">
                        <div class="p-6 flex-grow">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($module['title']); ?></h3>
                                <span class="px-2 py-1 rounded text-xs uppercase font-bold 
                                    <?php 
                                        if($module['status'] == 'completed') echo 'bg-green-100 text-green-700'; 
                                        elseif($module['status'] == 'in_progress') echo 'bg-blue-100 text-blue-700';
                                        else echo 'bg-gray-100 text-gray-700'; 
                                    ?>">
                                    <?php echo str_replace('_', ' ', $module['status']); ?>
                                </span>
                            </div>
                            <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars($module['description']); ?></p>
                        </div>
                        
                        <div class="bg-gray-50 p-4">
                            <div class="mb-2">
                                <div class="flex justify-between text-sm font-medium text-gray-600 mb-1">
                                    <span>Progress</span>
                                    <span><?php echo number_format($module['completion_percentage'], 0); ?>%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?php echo $module['completion_percentage']; ?>%"></div>
                                </div>
                            </div>
                            <?php
                                // The file path from the DB is relative to the project root. This script is in the 'crud' subdirectory, so we need to go up one level.
                                if (!empty($module['file_path']) && file_exists('../' . $module['file_path'])):
                            ?>
                                <?php
                                    // --- SIMPLIFIED APPROACH: Point directly to the PDF file's URL ---
                                    // The 'file_path' from the DB is 'uploads/filename.pdf'.
                                    // The 'uploads' folder is in the web root, so we can create a simple, root-relative URL.
                                    // This avoids all server path complexities.
                                    $file_url = urlencode('/' . $module['file_path']); // The file to open
                                    $module_id = $module['module_id']; // The module ID to track
                                ?>
                                <div class="flex gap-2 mt-2">
                                    <a href="pdfjs/web/viewer.html?file=<?php echo $file_url; ?>&moduleId=<?php echo $module_id; ?>" target="_blank" class="block text-center w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                                        <?php echo ($module['status'] === 'not_started') ? 'Start Module' : 'Continue'; ?>
                                    </a>
                                    <?php if ($module['status'] !== 'completed'): ?>
                                        <button 
                                            onclick="markModuleAsComplete(this, <?php echo $module['module_id']; ?>)"
                                            class="block text-center w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                                            Mark as Finished
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <button disabled class="w-full mt-2 bg-gray-400 cursor-not-allowed text-white font-bold py-2 px-4 rounded-lg">
                                    Not Available
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

</div>

<script>
    async function markModuleAsComplete(button, moduleId) {
        if (!moduleId) {
            console.error('Module ID is missing.');
            alert('Could not mark as complete: Module ID is missing.');
            return;
        }

        // Optional: Ask for confirmation
        if (!confirm('Are you sure you want to mark this module as complete?')) {
            return;
        }

        try {
            const response = await fetch('update_progress.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ moduleId: moduleId }),
            });

            if (response.ok) {
                // Reload the page to show the updated progress
                window.location.reload();
            } else {
                alert('There was an error marking the module as complete.');
            }
        } catch (error) {
            console.error('Error sending completion status:', error);
            alert('A network error occurred. Please try again.');
        }
    }
</script>

</body>
</html>