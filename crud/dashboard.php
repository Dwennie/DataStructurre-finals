<?php
// dashboard.php
session_start();

// 1. Check if the user is logged in and is an admin.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
// For an admin dashboard, you might also want to check the user_type.
// if ($_SESSION['user_type'] !== 'admin') {
//     echo "Access Denied.";
//     exit();
// }

include 'connection.php'; // Use the central mysqli connection

// 2. Fetch data for the new dashboard

// --- STATS ---
$totalUsersResult = $connection->query("SELECT COUNT(*) as count FROM Users");
$totalUsers = $totalUsersResult->fetch_assoc()['count'];

$totalModulesResult = $connection->query("SELECT COUNT(*) as count FROM Modules");
$totalModules = $totalModulesResult->fetch_assoc()['count'];

$inProgressResult = $connection->query("SELECT COUNT(*) as count FROM User_Progress WHERE status = 'in_progress'");
$inProgress = $inProgressResult->fetch_assoc()['count'];

$completedResult = $connection->query("SELECT COUNT(*) as count FROM User_Progress WHERE status = 'completed'");
$completed = $completedResult->fetch_assoc()['count'];

// --- MODULES TABLE ---
$modulesResult = $connection->query("SELECT module_id, title, description, created_at FROM Modules ORDER BY module_id DESC");
$modules = $modulesResult->fetch_all(MYSQLI_ASSOC);

// --- USER PROGRESS TABLE ---
$progressResult = $connection->query("
    SELECT up.progress_id, up.status, up.completion_percentage, up.last_accessed_at, u.first_name, u.last_name, m.title as module_title
    FROM User_Progress up
    JOIN Users u ON up.user_id = u.user_id
    JOIN Modules m ON up.module_id = m.module_id
    ORDER BY up.last_accessed_at DESC
    LIMIT 10
");
$userProgress = $progressResult->fetch_all(MYSQLI_ASSOC);

// --- USERS TABLE ---
$usersResult = $connection->query("SELECT user_id, first_name, last_name, email FROM Users WHERE user_type != 'admin' ORDER BY user_id DESC");
$users = $usersResult->fetch_all(MYSQLI_ASSOC);


?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Learner's Module</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100">

<div class="flex flex-col md:flex-row min-h-screen relative">

    <aside class="w-full md:w-64 bg-slate-900 text-white p-4 md:p-6 shrink-0">
        <h1 class="text-2xl font-bold mb-8">🎓 Learner's Module</h1>
        <nav class="flex flex-wrap gap-4 md:block md:space-y-3">
            <a href="#" class="block bg-slate-700 text-white rounded-md px-3 py-2">Dashboard</a>
            <a href="#users-section" class="block hover:bg-slate-700 rounded-md px-3 py-2">Users</a>
            <a href="#" class="block hover:text-blue-400">Reports</a>
            <form action="logout.php" method="POST" class="m-0">
                <button type="submit" class="block hover:text-blue-400 bg-transparent border-none p-0 cursor-pointer">Logout</button>
            </form>
        </nav>
    </aside>

    <main class="flex-1 p-4 md:p-8 overflow-hidden w-full">

        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="mb-4 p-4 bg-green-100 text-green-700 border border-green-400 rounded">
                <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="mb-4 p-4 bg-red-100 text-red-700 border border-red-400 rounded">
                <?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 md:mb-8 gap-4 sm:gap-0">
            <div>
                <h2 class="text-3xl font-bold">Admin Dashboard</h2>
                <p class="text-gray-500">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
            </div>
            <button onclick="openModal('addModuleModal')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold shadow transition">
                + Add Module
            </button>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-blue-500">
                <p class="text-gray-500">Total Modules</p>
                <h2 class="text-3xl font-bold"><?php echo $totalModules; ?></h2>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-indigo-500">
                <p class="text-gray-500">Total Users</p>
                <h2 class="text-3xl font-bold"><?php echo $totalUsers; ?></h2>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-yellow-500">
                <p class="text-gray-500">In Progress</p>
                <h2 class="text-3xl font-bold"><?php echo $inProgress; ?></h2>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
                <p class="text-gray-500">Completed</p>
                <h2 class="text-3xl font-bold"><?php echo $completed; ?></h2>
            </div>
        </div>

        <!-- Modules Table -->
        <div class="bg-white rounded-lg shadow-md mt-8 p-4 md:p-6 overflow-x-auto">
            <h3 class="text-xl font-bold mb-4">Modules</h3>
            <table class="w-full min-w-[600px]">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th class="p-3">ID</th>
                        <th class="p-3">Title</th>
                        <th class="p-3">Description</th>
                        <th class="p-3">Created At</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(!empty($modules)): foreach($modules as $module): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-3 text-gray-500">#<?php echo $module['module_id']; ?></td>
                        <td class="p-3 font-semibold text-gray-800"><?php echo htmlspecialchars($module['title']); ?></td>
                        <td class="p-3 text-sm text-gray-600"><?php echo htmlspecialchars(substr($module['description'], 0, 50)) . '...'; ?></td>
                        <td class="p-3 text-gray-500"><?php echo date('M d, Y', strtotime($module['created_at'])); ?></td>
                        <td class="p-3">
                            <button onclick="openEditModal('<?php echo $module['module_id']; ?>', '<?php echo htmlspecialchars(addslashes($module['title'])); ?>', '<?php echo htmlspecialchars(addslashes($module['description'])); ?>')" class="text-blue-600 hover:underline font-medium">
                                Edit
                            </button>
                            <form action="process_module.php" method="POST" class="inline-block m-0 ml-2" onsubmit="return confirm('Are you sure you want to delete this module?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="module_id" value="<?php echo $module['module_id']; ?>">
                                <button type="submit" class="text-red-600 hover:underline font-medium">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5" class="p-3 text-center text-gray-500">No modules found. Add one to get started.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent User Progress Table -->
        <div class="bg-white rounded-lg shadow-md mt-8 p-4 md:p-6 overflow-x-auto">
            <h3 class="text-xl font-bold mb-4">Recent User Activity</h3>
            <table class="w-full min-w-[800px]">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th class="p-3">User</th>
                        <th class="p-3">Module</th>
                        <th class="p-3">Completion %</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Last Accessed</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(!empty($userProgress)): foreach($userProgress as $progress): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-3 font-semibold text-gray-800"><?php echo htmlspecialchars($progress['first_name'] . ' ' . $progress['last_name']); ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($progress['module_title']); ?></td>
                        <td class="p-3 font-mono"><?php echo number_format($progress['completion_percentage'], 2); ?>%</td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs uppercase font-bold 
                                <?php 
                                    if($progress['status'] == 'completed') echo 'bg-green-100 text-green-700'; 
                                    elseif($progress['status'] == 'in_progress') echo 'bg-blue-100 text-blue-700';
                                    else echo 'bg-gray-100 text-gray-700'; 
                                ?>">
                                <?php echo str_replace('_', ' ', $progress['status']); ?>
                            </span>
                        </td>
                        <td class="p-3 text-sm text-gray-600">
                            <?php echo date('M d, Y h:i A', strtotime($progress['last_accessed_at'])); ?>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5" class="p-3 text-center text-gray-500">No user activity found yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Users Table Section -->
        <div id="users-section" class="bg-white rounded-lg shadow-md mt-8 p-4 md:p-6 overflow-x-auto">
            <h3 class="text-xl font-bold mb-4">Manage Users</h3>
            <table class="w-full min-w-[600px]">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th class="p-3">ID</th>
                        <th class="p-3">Full Name</th>
                        <th class="p-3">Email</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(!empty($users)): foreach($users as $user): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-3 text-gray-500">#<?php echo $user['user_id']; ?></td>
                        <td class="p-3 font-semibold text-gray-800"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                        <td class="p-3 text-gray-600"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="p-3">
                            <button class="text-blue-600 hover:underline font-medium">
                                View
                            </button>
                            <button class="text-red-600 hover:underline font-medium ml-2">
                                Delete
                            </button>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4" class="p-3 text-center text-gray-500">No student users found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>


    </main>
</div>

<!-- Add Module Modal -->
<div id="addModuleModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 px-4">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6 max-h-[90vh] overflow-y-auto">
        <h3 class="text-2xl font-bold mb-4">Add New Module</h3>
        <form action="process_module.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Module Title</label>
                <input type="text" name="title" required class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500" placeholder="e.g. Introduction to PHP">
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Description</label>
                <textarea name="description" rows="4" class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500" placeholder="Enter a brief description of the module."></textarea>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Module PDF File</label>
                <input type="file" name="module_file" accept="application/pdf" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            </div>

            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="closeModal('addModuleModal')" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 transition">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">Save Module</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Module Modal -->
<div id="editModuleModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 px-4">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-4 sm:p-6 max-h-[90vh] overflow-y-auto">
        <h3 class="text-2xl font-bold mb-4">Edit Module</h3>
        
        <form action="process_module.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="module_id" id="editModuleId">
            
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Module Title</label>
                <input type="text" name="title" id="editModuleTitle" required class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500">
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Description</label>
                <textarea name="description" id="editModuleDescription" rows="4" class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500"></textarea>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Update PDF File (Optional)</label>
                <input type="file" name="module_file" accept="application/pdf" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            </div>

            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="closeModal('editModuleModal')" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 transition">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(modalId) {
        document.getElementById(modalId).classList.remove('hidden');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    function openEditModal(id, title, description) {
        document.getElementById('editModuleId').value = id;
        document.getElementById('editModuleTitle').value = title;
        document.getElementById('editModuleDescription').value = description;
        openModal('editModuleModal');
    }

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({ behavior: 'smooth' });
        });
    });
</script>

</body>
</html>