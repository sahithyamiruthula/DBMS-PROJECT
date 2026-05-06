<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Database Viewer — HemoTrack</title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#080c10;--surface:#0d1117;--card:#111820;--border:#1c2940;--border2:#243352;
  --red:#e53e3e;--red-dim:rgba(229,62,62,.12);--rose:#ff6b6b;
  --teal:#00c9a7;--amber:#ffb347;--blue:#4a9eff;
  --text:#e8edf5;--muted:#6b7385;--text2:#a0aec0;
  --font:'Outfit',sans-serif;--mono:'JetBrains Mono',monospace;
}
body{font-family:var(--font);background:var(--bg);color:var(--text);min-height:100vh;padding:32px}
body::before{content:'';position:fixed;inset:0;background:radial-gradient(ellipse 600px 400px at 10% 20%,rgba(229,62,62,.05) 0%,transparent 70%);pointer-events:none}
h1{font-size:28px;font-weight:800;color:var(--red);margin-bottom:4px}
.sub{color:var(--muted);font-size:13px;margin-bottom:28px}
.back{
  display:inline-flex;align-items:center;gap:6px;padding:8px 16px;
  border-radius:9px;background:var(--card);border:1px solid var(--border);
  color:var(--text2);text-decoration:none;font-size:13px;font-weight:600;margin-bottom:24px;transition:all .2s;
}
.back:hover{border-color:var(--red);color:var(--rose)}
.stats{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:28px}
.stat{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:14px 20px;min-width:130px}
.stat-v{font-size:26px;font-weight:800;color:var(--red);font-family:var(--mono)}
.stat-l{font-size:11px;color:var(--muted);margin-top:2px}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px}
.tab{padding:8px 18px;border-radius:9px;cursor:pointer;font-size:13px;font-weight:600;background:var(--card);border:1px solid var(--border);color:var(--muted);transition:all .2s}
.tab:hover{color:var(--text);border-color:var(--border2)}
.tab.active{background:var(--red-dim);color:var(--rose);border-color:rgba(229,62,62,.3)}
.sec{display:none}.sec.active{display:block}
.tcard{background:var(--card);border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:20px}
.thead{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--border)}
.thead h3{font-size:14px;font-weight:700}
.rc{font-size:11px;color:var(--muted);background:var(--surface);padding:2px 9px;border-radius:20px;border:1px solid var(--border);font-family:var(--mono)}
.tw{overflow-x:auto}
table{width:100%;border-collapse:collapse}
thead th{text-align:left;padding:10px 14px;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--muted);background:rgba(255,255,255,.02);border-bottom:1px solid var(--border);white-space:nowrap}
tbody tr{border-bottom:1px solid rgba(255,255,255,.03);transition:background .15s}
tbody tr:last-child{border-bottom:none}
tbody tr:hover{background:rgba(255,255,255,.025)}
tbody td{padding:10px 14px;font-size:12.5px;white-space:nowrap}
.pk{color:var(--teal);font-family:var(--mono);font-weight:600;font-size:11px}
.nv{color:var(--muted);font-style:italic}
.badge{display:inline-flex;padding:2px 8px;border-radius:20px;font-size:10px;font-weight:700}
.b-ap{background:rgba(0,201,167,.12);color:var(--teal)}
.b-pu{background:rgba(74,158,255,.12);color:var(--blue)}
.b-rt{background:rgba(255,179,71,.12);color:var(--amber)}
.b-ex{background:var(--red-dim);color:var(--rose)}
.b-co{background:rgba(90,106,128,.12);color:var(--text2)}
.b-pe{background:rgba(255,179,71,.12);color:var(--amber)}
.b-fu{background:rgba(0,201,167,.12);color:var(--teal)}
.b-rj{background:var(--red-dim);color:var(--rose)}
.bl{font-family:var(--mono);font-weight:700;color:var(--rose);background:var(--red-dim);padding:2px 7px;border-radius:5px;font-size:12px}
.err{background:var(--red-dim);border:1px solid rgba(229,62,62,.3);color:var(--rose);padding:16px 20px;border-radius:12px;margin-bottom:20px}
</style>
</head>
<body>
<?php
require_once __DIR__ . '/includes/db.php';
try {
  $pdo = getDB();
  $blood_groups = $pdo->query("SELECT bg.*, COALESCE(i.units_available,0) AS units_available FROM blood_groups bg LEFT JOIN inventory i ON bg.blood_group_id=i.blood_group_id ORDER BY bg.blood_group_id")->fetchAll();
  $hospitals    = $pdo->query("SELECT * FROM hospitals ORDER BY hospital_id")->fetchAll();
  $donors       = $pdo->query("SELECT dn.*,bg.blood_type FROM donors dn JOIN blood_groups bg ON dn.blood_group_id=bg.blood_group_id ORDER BY dn.donor_id")->fetchAll();
  $recipients   = $pdo->query("SELECT rc.*,bg.blood_type,h.hospital_name FROM recipients rc JOIN blood_groups bg ON rc.blood_group_id=bg.blood_group_id LEFT JOIN hospitals h ON rc.hospital_id=h.hospital_id ORDER BY rc.recipient_id")->fetchAll();
  $donations    = $pdo->query("SELECT d.*,dn.donor_name,bg.blood_type,h.hospital_name FROM donations d JOIN donors dn ON d.donor_id=dn.donor_id JOIN blood_groups bg ON d.blood_group_id=bg.blood_group_id LEFT JOIN hospitals h ON d.hospital_id=h.hospital_id ORDER BY d.donation_id DESC")->fetchAll();
  $inventory    = $pdo->query("SELECT i.*,bg.blood_type FROM inventory i JOIN blood_groups bg ON i.blood_group_id=bg.blood_group_id ORDER BY i.units_available ASC")->fetchAll();
  $requests     = $pdo->query("SELECT r.*,rc.recipient_name,bg.blood_type,h.hospital_name FROM blood_requests r JOIN recipients rc ON r.recipient_id=rc.recipient_id JOIN blood_groups bg ON r.blood_group_id=bg.blood_group_id LEFT JOIN hospitals h ON r.hospital_id=h.hospital_id ORDER BY r.request_id DESC")->fetchAll();
  $err = null;
} catch(Exception $e){ $err=$e->getMessage(); }
?>
<a href="index.html" class="back">← Back to Dashboard</a>
<h1>🩸 Database Viewer</h1>
<p class="sub">Live view of all records in <strong>bloodbank_db</strong></p>
<?php if($err): ?><div class="err">❌ <?=htmlspecialchars($err)?></div><?php else: ?>
<div class="stats">
  <div class="stat"><div class="stat-v"><?=count($blood_groups)?></div><div class="stat-l">Blood Groups</div></div>
  <div class="stat"><div class="stat-v"><?=count($hospitals)?></div><div class="stat-l">Hospitals</div></div>
  <div class="stat"><div class="stat-v"><?=count($donors)?></div><div class="stat-l">Donors</div></div>
  <div class="stat"><div class="stat-v"><?=count($recipients)?></div><div class="stat-l">Recipients</div></div>
  <div class="stat"><div class="stat-v"><?=count($donations)?></div><div class="stat-l">Donations</div></div>
  <div class="stat"><div class="stat-v"><?=count($inventory)?></div><div class="stat-l">Inventory Rows</div></div>
  <div class="stat"><div class="stat-v"><?=count($requests)?></div><div class="stat-l">Requests</div></div>
</div>
<div class="tabs">
  <div class="tab active"  onclick="showTab('bg')">Blood Groups</div>
  <div class="tab"         onclick="showTab('hosp')">Hospitals</div>
  <div class="tab"         onclick="showTab('donors')">Donors</div>
  <div class="tab"         onclick="showTab('recip')">Recipients</div>
  <div class="tab"         onclick="showTab('don')">Donations</div>
  <div class="tab"         onclick="showTab('inv')">Inventory</div>
  <div class="tab"         onclick="showTab('req')">Requests</div>
</div>

<!-- Blood Groups -->
<div class="sec active" id="tab-bg"><div class="tcard">
  <div class="thead"><h3>blood_groups</h3><span class="rc"><?=count($blood_groups)?> rows</span></div>
  <div class="tw"><table>
    <thead><tr><th>blood_group_id</th><th>blood_type</th><th>description</th><th>units_available</th></tr></thead>
    <tbody><?php foreach($blood_groups as $r): ?><tr>
      <td class="pk">#<?=$r['blood_group_id']?></td>
      <td><span class="bl"><?=htmlspecialchars($r['blood_type'])?></span></td>
      <td><?=htmlspecialchars($r['description']??'')?:''?></td>
      <td><?=$r['units_available']?> units</td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</div></div>

<!-- Hospitals -->
<div class="sec" id="tab-hosp"><div class="tcard">
  <div class="thead"><h3>hospitals</h3><span class="rc"><?=count($hospitals)?> rows</span></div>
  <div class="tw"><table>
    <thead><tr><th>hospital_id</th><th>hospital_name</th><th>location</th><th>contact</th><th>email</th><th>created_at</th></tr></thead>
    <tbody><?php foreach($hospitals as $r): ?><tr>
      <td class="pk">#<?=$r['hospital_id']?></td>
      <td><strong><?=htmlspecialchars($r['hospital_name'])?></strong></td>
      <td><?=htmlspecialchars($r['location']??'')?:''?></td>
      <td><?=htmlspecialchars($r['contact']??'')?:''?></td>
      <td><?=htmlspecialchars($r['email']??'')?:''?></td>
      <td><?=$r['created_at']?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</div></div>

<!-- Donors -->
<div class="sec" id="tab-donors"><div class="tcard">
  <div class="thead"><h3>donors</h3><span class="rc"><?=count($donors)?> rows</span></div>
  <div class="tw"><table>
    <thead><tr><th>donor_id</th><th>donor_name</th><th>blood_type</th><th>age</th><th>gender</th><th>phone</th><th>email</th><th>last_donation</th></tr></thead>
    <tbody><?php foreach($donors as $r): ?><tr>
      <td class="pk">#<?=$r['donor_id']?></td>
      <td><strong><?=htmlspecialchars($r['donor_name'])?></strong></td>
      <td><span class="bl"><?=htmlspecialchars($r['blood_type'])?></span></td>
      <td><?=$r['age']??'—'?></td>
      <td><?=htmlspecialchars($r['gender']??'')?:''?></td>
      <td><?=htmlspecialchars($r['phone']??'')?:''?></td>
      <td><?=htmlspecialchars($r['email']??'')?:''?></td>
      <td><?=$r['last_donation']??'—'?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</div></div>

<!-- Recipients -->
<div class="sec" id="tab-recip"><div class="tcard">
  <div class="thead"><h3>recipients</h3><span class="rc"><?=count($recipients)?> rows</span></div>
  <div class="tw"><table>
    <thead><tr><th>recipient_id</th><th>recipient_name</th><th>blood_type</th><th>age</th><th>gender</th><th>phone</th><th>hospital</th></tr></thead>
    <tbody><?php foreach($recipients as $r): ?><tr>
      <td class="pk">#<?=$r['recipient_id']?></td>
      <td><strong><?=htmlspecialchars($r['recipient_name'])?></strong></td>
      <td><span class="bl"><?=htmlspecialchars($r['blood_type'])?></span></td>
      <td><?=$r['age']??'—'?></td>
      <td><?=htmlspecialchars($r['gender']??'')?:''?></td>
      <td><?=htmlspecialchars($r['phone']??'')?:''?></td>
      <td><?=htmlspecialchars($r['hospital_name']??'')?:'—'?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</div></div>

<!-- Donations -->
<div class="sec" id="tab-don"><div class="tcard">
  <div class="thead"><h3>donations</h3><span class="rc"><?=count($donations)?> rows</span></div>
  <div class="tw"><table>
    <thead><tr><th>donation_id</th><th>donor</th><th>blood_type</th><th>units</th><th>donation_date</th><th>hospital</th><th>status</th></tr></thead>
    <tbody><?php foreach($donations as $r):
      $cls=['Collected'=>'b-co','Tested'=>'b-pu','Available'=>'b-ap','Used'=>'b-co','Expired'=>'b-ex'][$r['status']]??'b-co';
    ?><tr>
      <td class="pk">#<?=$r['donation_id']?></td>
      <td><?=htmlspecialchars($r['donor_name'])?></td>
      <td><span class="bl"><?=htmlspecialchars($r['blood_type'])?></span></td>
      <td><?=$r['units']?></td>
      <td><?=$r['donation_date']?></td>
      <td><?=htmlspecialchars($r['hospital_name']??'')?:'—'?></td>
      <td><span class="badge <?=$cls?>"><?=$r['status']?></span></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</div></div>

<!-- Inventory -->
<div class="sec" id="tab-inv"><div class="tcard">
  <div class="thead"><h3>inventory</h3><span class="rc"><?=count($inventory)?> rows</span></div>
  <div class="tw"><table>
    <thead><tr><th>inventory_id</th><th>blood_type</th><th>units_available</th><th>units_reserved</th><th>updated_at</th></tr></thead>
    <tbody><?php foreach($inventory as $r): ?><tr>
      <td class="pk">#<?=$r['inventory_id']?></td>
      <td><span class="bl"><?=htmlspecialchars($r['blood_type'])?></span></td>
      <td><strong style="font-family:var(--mono)"><?=$r['units_available']?></strong></td>
      <td><?=$r['units_reserved']?></td>
      <td><?=$r['updated_at']?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</div></div>

<!-- Requests -->
<div class="sec" id="tab-req"><div class="tcard">
  <div class="thead"><h3>blood_requests</h3><span class="rc"><?=count($requests)?> rows</span></div>
  <div class="tw"><table>
    <thead><tr><th>request_id</th><th>recipient</th><th>blood_type</th><th>units</th><th>hospital</th><th>date</th><th>urgency</th><th>status</th><th>notes</th></tr></thead>
    <tbody><?php foreach($requests as $r):
      $sc=['Pending'=>'b-pe','Approved'=>'b-pu','Fulfilled'=>'b-fu','Rejected'=>'b-rj','Cancelled'=>'b-co'][$r['status']]??'b-co';
      $uc=['Normal'=>'b-co','Urgent'=>'b-rt','Critical'=>'b-ex'][$r['urgency']]??'b-co';
    ?><tr>
      <td class="pk">#<?=$r['request_id']?></td>
      <td><?=htmlspecialchars($r['recipient_name'])?></td>
      <td><span class="bl"><?=htmlspecialchars($r['blood_type'])?></span></td>
      <td><?=$r['units_requested']?></td>
      <td><?=htmlspecialchars($r['hospital_name']??'')?:'—'?></td>
      <td><?=$r['request_date']?></td>
      <td><span class="badge <?=$uc?>"><?=$r['urgency']?></span></td>
      <td><span class="badge <?=$sc?>"><?=$r['status']?></span></td>
      <td><?=htmlspecialchars($r['notes']??'')?:'—'?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</div></div>

<?php endif; ?>
<script>
function showTab(n){
  document.querySelectorAll('.sec').forEach(s=>s.classList.remove('active'));
  document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
  document.getElementById('tab-'+n).classList.add('active');
  event.target.classList.add('active');
}
</script>
</body>
</html>
