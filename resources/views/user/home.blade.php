<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Document</title>
</head>
<body>
    <form id="formAbsenUser" method="POST">
        <label for="inputKodeUser">Kode Absensi</label>
        <input type="text" name="code" id="inputKode" required>
        <button type="submit">Kirim Absensi</button>
    </form>
    <p id="pesanAbsen"></p>

    <script>
        document.addEventListener('DOMContentLoaded',() =>{
            const form = document.getElementById("formAbsenUser");
            const inputcode = document.getElementById("inputKode");
            const pesan = document.getElementById("pesanAbsen");
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            form.addEventListener('submit',async(e)=> {
                e.preventDefault();
                pesan.textContent = 'Memproses....';

                const res = await fetch('/attedance-codes-scan', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        ...(csrfToken ? {'X-CSRF-TOKEN': csrfToken} :{}),
                    },
                    credentials:'same-origin',
                    body: JSON.stringify({code: inputcode.value.trim()}),
                });
                const data = await res.json();
                pesan.textContent = data.message || (res.ok ? 'Absensi Berhasil' : 'Absensi Tidak Berhasil');
                
                if (res.ok){
                    inputcode.value = '';
                }
            });
        })
    </script>
</body>
</html>