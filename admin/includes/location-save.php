<?php
require_once __DIR__ . '/request.php';
require_once __DIR__ . '/ownership.php';
require_once __DIR__ . '/upload.php';
function kandagaSaveLocation($editing) {
    global $conn; kandagaPost(false); $new=null;$directory=ROOT_PATH.'/assets/images';
    try {
        $id=(int)($_POST['id_lokasi']??0);$name=trim($_POST['nama_tempat']??'');$country=trim($_POST['negara']??'');$address=$_POST['alamat']??'';$description=$_POST['deskripsi']??'';
        if(($editing&&$id<1)||$name===''||$country===''||mb_strlen($name)>255)throw new InvalidArgumentException('Nama tempat dan negara wajib diisi; nama maksimal 255 karakter.');
        $user=kandagaCurrentUser();
        if(!$editing&&$user['role']!=='admin')kandagaDeny('Tambah koleksi hanya dapat dilakukan administrator.');
        $old=null;
        if($editing){$stmt=$conn->prepare('SELECT foto_lokasi FROM tb_lokasi WHERE id_lokasi=?');$stmt->bind_param('i',$id);$stmt->execute();$old=$stmt->get_result()->fetch_assoc();if(!$old)throw new InvalidArgumentException('Lokasi tidak ditemukan.');if(!kandagaBolehKoleksi($conn,$id))kandagaDeny('Koleksi ini dipegang kurator lain. Hanya kurator penanggung jawab atau administrator yang dapat mengubahnya.');}
        $new=kandagaUpload('gambar',$directory,'lokasi');$photo=$new??($old['foto_lokasi']??'');

        // Kolom privasi lokasi (migrasi 026). Form lama tanpa field ini tetap
        // memakai nilai default yang aman.
        $privacyReady = (int) $conn->query(
            "SELECT COUNT(*) AS n FROM information_schema.COLUMNS
             WHERE table_schema = DATABASE() AND table_name = 'tb_lokasi'
               AND column_name IN ('jenis_koleksi','izin_tampil_alamat','kota_kabupaten')"
        )->fetch_assoc()['n'] === 3;
        $jenis = (string) ($_POST['jenis_koleksi'] ?? 'institusi');
        if (!in_array($jenis, ['institusi', 'pribadi', 'adat', 'lainnya'], true)) $jenis = 'institusi';
        $kota = trim(strip_tags((string) ($_POST['kota_kabupaten'] ?? '')));
        if (mb_strlen($kota, 'UTF-8') > 150) throw new InvalidArgumentException('Kota/kabupaten maksimal 150 karakter.');
        $izinAlamat = !empty($_POST['izin_tampil_alamat']) ? 1 : 0;

        if ($privacyReady) {
            if ($editing) {
                $stmt=$conn->prepare('UPDATE tb_lokasi SET nama_tempat=?,negara=?,alamat=?,deskripsi=?,foto_lokasi=?,jenis_koleksi=?,izin_tampil_alamat=?,kota_kabupaten=? WHERE id_lokasi=?');
                $stmt->bind_param('ssssssisi',$name,$country,$address,$description,$photo,$jenis,$izinAlamat,$kota,$id);
            } else {
                $stmt=$conn->prepare('INSERT INTO tb_lokasi (nama_tempat,negara,alamat,deskripsi,foto_lokasi,jenis_koleksi,izin_tampil_alamat,kota_kabupaten,tanggal_input) VALUES (?,?,?,?,?,?,?,?,NOW())');
                $stmt->bind_param('ssssssis',$name,$country,$address,$description,$photo,$jenis,$izinAlamat,$kota);
            }
        } elseif ($editing) {
            $stmt=$conn->prepare('UPDATE tb_lokasi SET nama_tempat=?,negara=?,alamat=?,deskripsi=?,foto_lokasi=? WHERE id_lokasi=?');
            $stmt->bind_param('sssssi',$name,$country,$address,$description,$photo,$id);
        } else {
            $stmt=$conn->prepare('INSERT INTO tb_lokasi (nama_tempat,negara,alamat,deskripsi,foto_lokasi,tanggal_input) VALUES (?,?,?,?,?,NOW())');
            $stmt->bind_param('sssss',$name,$country,$address,$description,$photo);
        }
        $stmt->execute();echo 'success';
    }catch(Throwable $error){if($new)kandagaRemoveUpload($directory,$new);kandagaFailure($error);}
}
