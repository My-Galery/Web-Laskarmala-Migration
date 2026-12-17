<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DewanController extends Controller
{
    public function index(): View
    {
        $nodes = [
            ['id' => 'mabigus', 'rows' => ['MABIGUS'], 'level' => 'gudep', 'x' => 583, 'y' => 55, 'w' => 255, 'h' => 62, 'fs' => 36],
            ['id' => 'gudep', 'rows' => ['Pembina Gudep'], 'level' => 'gudep', 'x' => 535, 'y' => 210, 'w' => 351, 'h' => 62, 'fs' => 38],
            ['id' => 'psPutra', 'rows' => ['Pembina Satuan', 'Putra'], 'level' => 'gudep', 'x' => 230, 'y' => 327, 'w' => 351, 'h' => 111, 'fs' => 38],
            ['id' => 'psPutri', 'rows' => ['Pembina Satuan', 'Putri'], 'level' => 'gudep', 'x' => 840, 'y' => 327, 'w' => 351, 'h' => 111, 'fs' => 38],
            ['id' => 'dewanAmbalan', 'rows' => ['Dewan Ambalan'], 'level' => 'ambalan', 'x' => 230, 'y' => 545, 'w' => 351, 'h' => 62, 'fs' => 40],
            ['id' => 'dewanKehormatan', 'rows' => ['Dewan Kehormatan'], 'level' => 'hormat', 'x' => 815, 'y' => 545, 'w' => 413, 'h' => 62, 'fs' => 40],
            ['id' => 'paPutra', 'rows' => ['Pemangku Adat', 'Putra'], 'level' => 'ambalan', 'x' => 294, 'y' => 667, 'w' => 302, 'h' => 86, 'fs' => 31],
            ['id' => 'paPutri', 'rows' => ['Pemangku Adat', 'Putri'], 'level' => 'ambalan', 'x' => 818, 'y' => 667, 'w' => 302, 'h' => 86, 'fs' => 31],
            ['id' => 'prPutra', 'rows' => ['Pradana Putra'], 'level' => 'ambalan', 'x' => 294, 'y' => 821, 'w' => 302, 'h' => 53, 'fs' => 32],
            ['id' => 'prPutri', 'rows' => ['Pradana Putri'], 'level' => 'ambalan', 'x' => 818, 'y' => 821, 'w' => 302, 'h' => 53, 'fs' => 32],
            ['id' => 'wpPutra', 'rows' => ['Wakil Pradana', 'Putra'], 'level' => 'ambalan', 'x' => 294, 'y' => 942, 'w' => 302, 'h' => 86, 'fs' => 32],
            ['id' => 'wpPutri', 'rows' => ['Wakil Pradana', 'Putri'], 'level' => 'ambalan', 'x' => 818, 'y' => 942, 'w' => 302, 'h' => 86, 'fs' => 32],
            ['id' => 'kerani1', 'rows' => ['Kerani 1'], 'level' => 'ambalan', 'x' => 216, 'y' => 1159, 'w' => 301, 'h' => 53, 'fs' => 32, 'group' => 'Kerani', 'number' => 1],
            ['id' => 'kerani2', 'rows' => ['Kerani 2'], 'level' => 'ambalan', 'x' => 216, 'y' => 1237, 'w' => 301, 'h' => 53, 'fs' => 32, 'group' => 'Kerani', 'number' => 2],
            ['id' => 'kerani3', 'rows' => ['Kerani 3'], 'level' => 'ambalan', 'x' => 216, 'y' => 1315, 'w' => 301, 'h' => 53, 'fs' => 32, 'group' => 'Kerani', 'number' => 3],
            ['id' => 'kerani4', 'rows' => ['Kerani 4'], 'level' => 'ambalan', 'x' => 216, 'y' => 1393, 'w' => 301, 'h' => 53, 'fs' => 32, 'group' => 'Kerani', 'number' => 4],
            ['id' => 'hpd1', 'rows' => ['HPD 1'], 'level' => 'ambalan', 'x' => 556, 'y' => 1159, 'w' => 302, 'h' => 53, 'fs' => 32, 'group' => 'HPD', 'number' => 1],
            ['id' => 'hpd2', 'rows' => ['HPD 2'], 'level' => 'ambalan', 'x' => 556, 'y' => 1237, 'w' => 302, 'h' => 53, 'fs' => 32, 'group' => 'HPD', 'number' => 2],
            ['id' => 'hpd3', 'rows' => ['HPD 3'], 'level' => 'ambalan', 'x' => 556, 'y' => 1316, 'w' => 302, 'h' => 53, 'fs' => 32, 'group' => 'HPD', 'number' => 3],
            ['id' => 'juru1', 'rows' => ['Juru Uang 1'], 'level' => 'ambalan', 'x' => 897, 'y' => 1159, 'w' => 301, 'h' => 53, 'fs' => 32, 'group' => 'Juru Uang', 'number' => 1],
            ['id' => 'juru2', 'rows' => ['Juru Uang 2'], 'level' => 'ambalan', 'x' => 897, 'y' => 1237, 'w' => 301, 'h' => 53, 'fs' => 32, 'group' => 'Juru Uang', 'number' => 2],
            ['id' => 'kkA', 'rows' => ['Ketua Komisi A'], 'level' => 'ambalan', 'x' => 216, 'y' => 1539, 'w' => 301, 'h' => 53, 'fs' => 31],
            ['id' => 'kkB', 'rows' => ['Ketua Komisi B'], 'level' => 'ambalan', 'x' => 556, 'y' => 1539, 'w' => 302, 'h' => 53, 'fs' => 31],
            ['id' => 'kkC', 'rows' => ['Ketua Komisi C'], 'level' => 'ambalan', 'x' => 897, 'y' => 1539, 'w' => 301, 'h' => 53, 'fs' => 31],
            ['id' => 'anggota', 'rows' => ['ANGGOTA'], 'level' => 'ambalan', 'x' => 556, 'y' => 1687, 'w' => 302, 'h' => 53, 'fs' => 30],
        ];

        $nodesByGroup = [
            'kerani' => ['kerani1', 'kerani2', 'kerani3', 'kerani4'],
            'hpd' => ['hpd1', 'hpd2', 'hpd3'],
            'juru' => ['juru1', 'juru2'],
            'komisi' => ['kkA', 'kkB', 'kkC'],
        ];

        $lines = [
            ['id' => 'g1', 'type' => 'perintah', 'd' => 'M710 126V196', 'dots' => [[710, 126]], 'arrows' => [[710, 209]], 'from' => ['mabigus'], 'to' => ['gudep']],
            ['id' => 'g2', 'type' => 'koordinasi', 'd' => 'M526 242H400V318', 'dots' => [[526, 242], [400, 318]], 'from' => ['gudep'], 'to' => ['psPutra']],
            ['id' => 'g3', 'type' => 'koordinasi', 'd' => 'M895 242H1020V318', 'dots' => [[895, 242], [1020, 318]], 'from' => ['gudep'], 'to' => ['psPutri']],
            ['id' => 'g4', 'type' => 'koordinasi', 'd' => 'M590 384H831', 'dots' => [[590, 384], [831, 384]], 'from' => ['psPutra'], 'to' => ['psPutri']],
            ['id' => 'g5', 'type' => 'perintah', 'd' => 'M400 447V531', 'dots' => [[400, 447]], 'arrows' => [[400, 544]], 'from' => ['psPutra'], 'to' => ['dewanAmbalan']],
            ['id' => 'g6', 'type' => 'perintah', 'd' => 'M1020 447V497H447V531', 'dots' => [[1020, 447]], 'arrows' => [[447, 544]], 'from' => ['psPutri'], 'to' => ['dewanAmbalan']],
            ['id' => 'g7', 'type' => 'bagian', 'dashed' => true, 'small' => true, 'd' => 'M585 577H815', 'from' => ['dewanAmbalan'], 'to' => ['dewanKehormatan']],
            ['id' => 'g8', 'type' => 'hubung', 'small' => true, 'd' => 'M400 607V667', 'from' => ['dewanAmbalan'], 'to' => ['paPutra']],
            ['id' => 'g9', 'type' => 'koordinasi', 'small' => true, 'd' => 'M598 709H813', 'dots' => [[598, 709], [813, 709]], 'from' => ['paPutra'], 'to' => ['paPutri']],
            ['id' => 'g10', 'type' => 'perintah', 'small' => true, 'd' => 'M446 753V811', 'arrows' => [[446, 820]], 'from' => ['paPutra'], 'to' => ['prPutra']],
            ['id' => 'g11', 'type' => 'perintah', 'small' => true, 'd' => 'M970 753V811', 'arrows' => [[970, 820]], 'from' => ['paPutri'], 'to' => ['prPutri']],
            ['id' => 'g12', 'type' => 'koordinasi', 'small' => true, 'd' => 'M598 847H813', 'dots' => [[598, 847], [813, 847]], 'from' => ['prPutra'], 'to' => ['prPutri']],
            ['id' => 'g13', 'type' => 'perintah', 'small' => true, 'd' => 'M445 874V931', 'arrows' => [[445, 940]], 'from' => ['prPutra'], 'to' => ['wpPutra']],
            ['id' => 'g14', 'type' => 'perintah', 'small' => true, 'd' => 'M970 874V931', 'arrows' => [[970, 940]], 'from' => ['prPutri'], 'to' => ['wpPutri']],
            ['id' => 'g15', 'type' => 'batas', 'small' => true, 'd' => 'M294 847H185V1493H1229V847H1119', 'from' => ['prPutra', 'prPutri'], 'to' => ['wpPutra', 'wpPutri', ...$nodesByGroup['kerani'], ...$nodesByGroup['hpd'], ...$nodesByGroup['juru']]],
            ['id' => 'g16', 'type' => 'perintah', 'small' => true, 'd' => 'M443 1028V1092H969V1028M366 1092H1048M366 1092V1145M707 1092V1145M1048 1092V1145', 'arrows' => [[366, 1157], [707, 1157], [1048, 1157]], 'from' => ['wpPutra', 'wpPutri'], 'to' => [...$nodesByGroup['kerani'], ...$nodesByGroup['hpd'], ...$nodesByGroup['juru']]],
            ['id' => 'g17', 'type' => 'perintah', 'small' => true, 'd' => 'M366 1493V1528M707 1493V1528M1048 1493V1528', 'arrows' => [[366, 1539], [707, 1539], [1048, 1539]], 'from' => ['prPutra', 'prPutri'], 'to' => $nodesByGroup['komisi']],
            ['id' => 'g18', 'type' => 'bagian', 'dashed' => true, 'small' => true, 'd' => 'M366 1599V1640H1048V1599M707 1599V1682', 'dots' => [[366, 1599], [707, 1599], [1048, 1599], [707, 1682]], 'from' => $nodesByGroup['komisi'], 'to' => ['anggota']],
        ];

        return view('public.dewan.index', [
            'nodes' => $nodes,
            'lines' => $lines,
            'levelLabels' => [
                'gudep' => 'Struktur Organisasi Gudep',
                'ambalan' => 'Struktur Organisasi Dewan Ambalan',
                'hormat' => 'Struktur Organisasi Dewan Kehormatan',
            ],
        ]);
    }
}
