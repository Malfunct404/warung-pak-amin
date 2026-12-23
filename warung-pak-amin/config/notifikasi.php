<?php

function buat_notifikasi(
    $koneksi,
    $id_user,
    $judul,
    $pesan
) {

    $id_user = intval($id_user);

    $stmt = mysqli_prepare(
        $koneksi,

        "INSERT INTO notifikasi
        (
            id_user,
            judul,
            pesan,
            status
        )

        VALUES
        (
            ?,
            ?,
            ?,
            'belum_dibaca'
        )"
    );


    if (!$stmt) {
        return false;
    }


    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_user,
        $judul,
        $pesan
    );


    $berhasil =
        mysqli_stmt_execute(
            $stmt
        );


    mysqli_stmt_close(
        $stmt
    );


    return $berhasil;
}

?>