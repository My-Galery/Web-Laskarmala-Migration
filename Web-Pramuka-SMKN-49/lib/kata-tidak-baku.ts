// Daftar kata tidak baku → bentuk baku (mengacu KBBI/PUEBI). Tambahkan baris baru di sini kapan saja: ["salah", "benar"].
// Isi "benar" dengan "" untuk kata yang sebaiknya dihapus pada tulisan formal.
export const KATA_TIDAK_BAKU: [string, string][] = [
  // Ejaan
  ["aktifitas", "aktivitas"], ["kreatifitas", "kreativitas"], ["produktifitas", "produktivitas"], ["efektifitas", "efektivitas"],
  ["motifasi", "motivasi"], ["realita", "realitas"], ["analisa", "analisis"], ["diagnosa", "diagnosis"], ["hipotesa", "hipotesis"],
  ["apotik", "apotek"], ["antri", "antre"], ["atlit", "atlet"], ["azas", "asas"], ["cabe", "cabai"], ["cidera", "cedera"],
  ["detil", "detail"], ["ijin", "izin"], ["jadual", "jadwal"], ["jaman", "zaman"], ["jum'at", "Jumat"], ["kwalitas", "kualitas"],
  ["kwantitas", "kuantitas"], ["komplit", "komplet"], ["kuatir", "khawatir"], ["nafas", "napas"], ["nasehat", "nasihat"],
  ["nopember", "November"], ["obyek", "objek"], ["subyek", "subjek"], ["obyektif", "objektif"], ["subyektif", "subjektif"],
  ["praktek", "praktik"], ["mempraktekkan", "mempraktikkan"], ["dipraktekkan", "dipraktikkan"], ["propinsi", "provinsi"],
  ["prosentase", "persentase"], ["presentase", "persentase"], ["ketrampilan", "keterampilan"], ["trampil", "terampil"],
  ["resiko", "risiko"], ["sistim", "sistem"], ["standart", "standar"], ["tehnik", "teknik"], ["tehnologi", "teknologi"],
  ["telpon", "telepon"], ["hakekat", "hakikat"], ["himbauan", "imbauan"], ["karir", "karier"], ["katagori", "kategori"],
  ["komplek", "kompleks"], ["konsekwen", "konsekuen"], ["kordinasi", "koordinasi"], ["menejemen", "manajemen"], ["metoda", "metode"],
  ["mushola", "musala"], ["musholla", "musala"], ["nampak", "tampak"], ["negri", "negeri"], ["orisinil", "orisinal"],
  ["pasport", "paspor"], ["respon", "respons"], ["rejeki", "rezeki"], ["sekedar", "sekadar"], ["sholat", "salat"], ["shalat", "salat"],
  ["silahkan", "silakan"], ["sprei", "seprai"], ["syah", "sah"], ["tentram", "tenteram"], ["tradisionil", "tradisional"],
  ["vidio", "video"], ["wudhu", "wudu"], ["ekstrim", "ekstrem"], ["efesien", "efisien"], ["fikir", "pikir"], ["fikiran", "pikiran"],
  ["faham", "paham"], ["ma'af", "maaf"], ["ijasah", "ijazah"], ["ramadhan", "Ramadan"], ["rapih", "rapi"], ["rame", "ramai"],
  ["ketauan", "ketahuan"], ["kemaren", "kemarin"], ["perduli", "peduli"], ["bifak", "bivak"], ["fotocopy", "fotokopi"], ["magrib", "magrib"],
  // Imbuhan
  ["merubah", "mengubah"], ["dirubah", "diubah"], ["mempengaruhi", "memengaruhi"], ["mengkonsumsi", "mengonsumsi"],
  ["mengkoordinir", "mengoordinasi"], ["mengkoordinasi", "mengoordinasi"], ["mengkomunikasikan", "mengomunikasikan"],
  ["mentaati", "menaati"], ["menterjemahkan", "menerjemahkan"], ["mensukseskan", "menyukseskan"], ["menghandle", "menangani"],
  ["dikarenakan", "karena"],
  // Penulisan "di" dan kata depan
  ["dimana", "di mana"], ["disini", "di sini"], ["disitu", "di situ"], ["disana", "di sana"], ["diatas", "di atas"],
  ["dibawah", "di bawah"], ["didalam", "di dalam"], ["diluar", "di luar"], ["disamping", "di samping"], ["disekitar", "di sekitar"],
  // Bahasa percakapan dan singkatan tidak baku
  ["nggak", "tidak"], ["ngga", "tidak"], ["gak", "tidak"], ["ga", "tidak"], ["gk", "tidak"], ["tdk", "tidak"], ["yg", "yang"],
  ["dg", "dengan"], ["dgn", "dengan"], ["utk", "untuk"], ["krn", "karena"], ["karna", "karena"], ["sbg", "sebagai"], ["jgn", "jangan"],
  ["udah", "sudah"], ["udh", "sudah"], ["dah", "sudah"], ["sdh", "sudah"], ["belom", "belum"], ["blm", "belum"], ["emang", "memang"],
  ["gimana", "bagaimana"], ["gmn", "bagaimana"], ["kayak", "seperti"], ["kalo", "kalau"], ["bgt", "sekali"], ["banget", "sekali"],
  ["aja", "saja"], ["doang", "saja"], ["cuma", "hanya"], ["bikin", "membuat"], ["trus", "lalu"], ["tapi", "tetapi"],
  ["makasih", "terima kasih"], ["gue", "saya"], ["elu", "Anda"], ["loe", "Anda"], ["pake", "pakai"], ["ntar", "nanti"],
  ["gede", "besar"], ["org", "orang"], ["kmu", "kamu"], ["thn", "tahun"], ["bln", "bulan"],
  ["nih", ""], ["tuh", ""], ["sih", ""], ["dong", ""], ["deh", ""],
  // Kata asing yang punya padanan formal
  ["download", "unduh"], ["upload", "unggah"], ["online", "daring"], ["offline", "luring"], ["link", "tautan"], ["file", "berkas"],
  ["update", "pembaruan"], ["event", "acara"], ["hobby", "hobi"], ["camping", "berkemah"],
];
