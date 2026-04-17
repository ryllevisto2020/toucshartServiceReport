<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>500 - Unexpected Error</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 flex flex-col items-center justify-center min-h-screen relative overflow-hidden">

  <!-- Huge faded 500 background number -->
  <h1 class="absolute text-[40rem] md:text-[50rem] font-extrabold text-gray-100 select-none leading-none">500</h1>

  <!-- Main content -->
  <div class="relative z-10 text-center px-6">
    <img src="{{ asset('website/error.png') }}" 
         alt="Error Image" 
         class="w-72 md:w-96 mx-auto mb-10 drop-shadow-lg">
    
    <h2 class="text-5xl md:text-6xl font-extrabold mb-4 text-gray-800">Unexpected Error</h2>
    <p class="text-xl md:text-2xl text-gray-600 mb-8 max-w-2xl mx-auto">
      Something went wrong on our end. Please try again later.
    </p>

    <a href="{{ url('/') }}" 
       class="inline-block bg-blue-600 text-white text-lg font-semibold px-8 py-4 rounded-xl shadow-md hover:bg-blue-700 hover:shadow-lg transition-all duration-300">
      Go to Homepage
    </a>
  </div>

</body>
</html>
