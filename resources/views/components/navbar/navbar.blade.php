    <!--navbar e bolo -->
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="ie=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Document</title>
    </head>
    <body>
         <div class="w-full bg-brand-yellow flex items-center justify-between px-4 sm:px-8 md:px-20 py-2 md:py-4 rounded-lg sticky top-0 z-50">

    <div class="flex items-center gap-2 md:gap-4">
        <img src="{{ asset('img/pensmateLogo.png') }}" alt="logo"
             class="h-10 w-10 sm:h-14 sm:w-14 md:h-20 md:w-20">
        <h1 class="text-lg sm:text-2xl md:text-3xl font-bold">ADMIN PANEL</h1>
    </div>

    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit">
            <img src="{{ asset('img/logout.svg') }}" alt="logout"
                 class="h-6 w-6 sm:h-8 sm:w-8 md:h-10 md:w-10">
        </button>
    </form>
</div>
    </body>
    </html>
       