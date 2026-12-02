<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Pensmate Login</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <div class="flex"> 
        <div class="w-64 h-screen bg-brand-blue"></div>

        <main class="flex-1 flex flex-col items-center justify-center bg-white bg-repeat bg-cover">
            <div>
                <img src="{{asset('img/pensmateLogo.png')}}" alt="logo" class="w-120" mb-4>
            </div>
            <form action="{{route('login.store')}}" method="POST" class="space-y-4 max-w-md mx-auto -translate-y-15">
                @csrf
                <div>
                    <input type="text" id="login" name="login" class="w-full border border-gray-300 rounded-lg 
                     px-3 py-2 focus:outline-none
                     focus:ring-2 focus:ring-brand-blue" placeholder="Nama Lengkap / NRP">
                </div>
                <div>
                    <input type="password" id="password" name="password" class="w-full border border-gray-300 rounded-lg 
                     px-3 py-2 focus:outline-none
                     focus:ring-2 focus:ring-brand-blue" placeholder="Password">
                    @error('login')
                          <p class="text-red-500 text-sm mt-1">{{$message}}</p>
                     @enderror
                </div>
                <div class="flex justify-center">
                    <button type="submit" class="w-82 h-12 text-2xl  bg-linear-to-r 
                    from-brand-yellow from-22% to-brand-blue justify-center text-white font-bold px-2 py-2 rounded-lg">LOGIN</button>
                </div>  
            </form>
        </main>

        <div class="w-64 h-screen bg-brand-yellow"></div>
    </div>
</body>
</html>