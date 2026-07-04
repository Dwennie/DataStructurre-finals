

<?php
// Start the session to check if the user is already logged in
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: crud/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Learner's Module Login</title>
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
    
<body class="bg-gray-100">
  <div class="flex justify-center items-center h-screen">
    <div class="bg-white p-6 rounded shadow-md w-96">
      <!-- Login Form -->
      <form method="POST" action="crud/validate_login.php">
        <h1 class="text-center text-2xl font-bold mb-4">
          Learner's Module Login
        </h1>

        <div class="mb-4">
          <input
            type="email"
            name="email"
            class="border border-gray-300 py-2 px-2 w-full rounded focus:outline-blue-500"
            placeholder="Enter email"
            autofocus
            required
          >
        </div>

        <div class="mb-4">
          <input
            type="password"
            name="password"
            class="border border-gray-300 py-2 px-2 w-full rounded focus:outline-blue-500"
            placeholder="Enter password"
            required
          >
        </div>

        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition-colors">
          LOGIN
        </button>
      </form>

      <!-- "Create Account" Button -->
      <button
        data-dialog-target="modal"
        type="button"
        class="w-full rounded-md bg-gray-500 mt-5 font-bold py-2 px-4 text-white transition-all shadow-md hover:bg-gray-600"
      >
        CREATE AN ACCOUNT
      </button>

      <!-- Registration Modal -->
      <div
        data-dialog-backdrop="modal"
        data-dialog-backdrop-close="true"
        class="pointer-events-none fixed inset-0 z-[999] grid h-screen w-screen place-items-center bg-black bg-opacity-60 opacity-0 backdrop-blur-sm transition-opacity duration-300"
      >
        <div
          data-dialog="modal"
          class="relative m-4 p-6 w-96 rounded-lg bg-white shadow-lg"
        >
          <div class="flex items-center pb-4 text-xl font-bold text-slate-800">
            Create New Account
          </div>

          <div class="border-t border-slate-200 py-4">
            <form method="POST" action="crud/create_account.php">
              <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                <input type="text" name="new_account_firstname_input" class="border border-gray-300 py-2 px-2 w-full rounded" placeholder="e.g. John" required>
              </div>
              <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                <input type="text" name="new_account_lastname_input" class="border border-gray-300 py-2 px-2 w-full rounded" placeholder="e.g. Doe" required>
              </div>
              <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="new_account_email_input" class="border border-gray-300 py-2 px-2 w-full rounded" placeholder="e.g. john.doe@example.com" required>
              </div>
              <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="new_account_password_input" class="border border-gray-300 py-2 px-2 w-full rounded" placeholder="Create a password" required>
              </div>
              <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition-colors">
                REGISTER
              </button>
            </form>
          </div>

          <div class="flex justify-end pt-2">
            <button data-dialog-close="true" type="button" class="text-sm text-gray-500 hover:text-red-500 font-semibold">
              Cancel
            </button>
          </div>
        </div>
      </div>

    </div>
  </div>

  <script>
    const openBtn = document.querySelector('[data-dialog-target="modal"]');
    const closeBtns = document.querySelectorAll('[data-dialog-close="true"]');
    const backdrop = document.querySelector('[data-dialog-backdrop="modal"]');

    openBtn.addEventListener('click', () => {
      backdrop.classList.remove('pointer-events-none', 'opacity-0');
      backdrop.classList.add('opacity-100');
    });

    closeBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        backdrop.classList.add('pointer-events-none', 'opacity-0');
        backdrop.classList.remove('opacity-100');
      });
    });
  </script>
</body>
</html>