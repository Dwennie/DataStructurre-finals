<?php
session_start();

// 1. Check if the user is logged in and is an admin.
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

include 'connection.php';

// 2. Fetch all non-admin users
$query = "SELECT user_id, first_name, last_name, email, created_at FROM Users WHERE user_type != 'admin' ORDER BY user_id DESC";
$result = $connection->query($query);
$users = $result->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users - Admin Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100">

<div class="flex flex-col md:flex-row min-h-screen relative">

    <!-- Sidebar -->
    <aside class="w-full md:w-64 bg-slate-900 text-white p-4 md:p-6 shrink-0">
        <h1 class="text-2xl font-bold mb-8">🎓 Learner's Module</h1>
        <nav class="flex flex-wrap gap-4 md:block md:space-y-3">
            <a href="dashboard.php" class="block hover:bg-slate-700 rounded-md px-3 py-2">Dashboard</a>
            <a href="users.php" class="block bg-slate-700 text-white rounded-md px-3 py-2">Users</a>
            <a href="#" class="block hover:text-blue-400">Reports</a>
            <form action="logout.php" method="POST" class="m-0">
                <button type="submit" class="block hover:text-blue-400 bg-transparent border-none p-0 cursor-pointer">Logout</button>
            </form>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-4 md:p-8 overflow-hidden w-full">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 md:mb-8 gap-4 sm:gap-0">
            <div>
                <h2 class="text-3xl font-bold">Manage Users</h2>
                <p class="text-gray-500">List of all student accounts.</p>
            </div>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-lg shadow-md mt-8 p-4 md:p-6 overflow-x-auto">
            <h3 class="text-xl font-bold mb-4">Students</h3>
            <table class="w-full min-w-[600px]">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th class="p-3">ID</th>
                        <th class="p-3">Full Name</th>
                        <th class="p-3">Email</th>
                        <th class="p-3">Date Registered</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(!empty($users)): foreach($users as $user): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-3 text-gray-500">#<?php echo $user['user_id']; ?></td>
                        <td class="p-3 font-semibold text-gray-800"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                        <td class="p-3 text-gray-600"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="p-3 text-gray-500"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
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
                    <tr><td colspan="5" class="p-3 text-center text-gray-500">No student users found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

</body>
</html>