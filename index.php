<?php
// index.php - render UI and load data_public.json
$data = json_decode(file_get_contents(__DIR__ . '/data_public.json'), true);
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Verifikasi Unduhan PDF - Bebras</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1>Daftar Sekolah</h1>
<ul>
<?php foreach($data as $entry): ?>
  <li>
    <strong><?=htmlspecialchars($entry['sekolah'])?></strong>
    <br>Pendamping: <?=htmlspecialchars(implode(', ', $entry['pendamping']))?>
    <br><button class="dl-btn" data-file="<?=htmlspecialchars($entry['pdf_file'])?>">Download PDF</button>
  </li>
<?php endforeach; ?>
</ul>

<div id="modal" style="display:none;">
  <div>
    <label>Masukkan kode 4 digit:</label>
    <input id="code" type="text" maxlength="4">
    <button id="verifyBtn">Verify</button>
    <button id="cancelBtn">Cancel</button>
    <div id="msg"></div>
  </div>
</div>

<script>
let selectedFile = null;
document.querySelectorAll('.dl-btn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        selectedFile = btn.dataset.file;
        document.getElementById('modal').style.display = 'block';
        document.getElementById('msg').textContent = '';
        document.getElementById('code').value = '';
    });
});
document.getElementById('cancelBtn').addEventListener('click', ()=>{document.getElementById('modal').style.display='none';});
document.getElementById('verifyBtn').addEventListener('click', async ()=>{
    const code = document.getElementById('code').value.trim();
    if(!/^\d{4}$/.test(code)){ document.getElementById('msg').textContent = 'Masukkan 4 digit angka'; return; }
    const resp = await fetch('verify.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({pdf_file:selectedFile, code:code})
    });
    const data = await resp.json();
    if(data.status === 'ok'){
        // redirect to download with token
        window.location = 'download.php?token=' + encodeURIComponent(data.token);
    } else {
        document.getElementById('msg').textContent = data.message || 'Verifikasi gagal';
    }
});
</script>
</body>
</html>
