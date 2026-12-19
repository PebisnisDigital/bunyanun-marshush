export const programs = Object.freeze([
  {id:'hadiah-quran', type:'Wakaf', icon:'📖', name:'Hadiah Al-Qur’an', description:'Dukung pengadaan mushaf untuk kegiatan mengaji dan menghafal para santri.'},
  {id:'mencetak-ulama', type:'Pendidikan', icon:'🎓', name:'Mencetak 1.000 Ulama', description:'Dukung pendidikan dan pembinaan santri yang sedang menekuni ilmu agama.'},
  {id:'sedekah-subuh', type:'Sedekah', icon:'☀️', name:'Sedekah Subuh', description:'Salurkan sedekah untuk membantu kebutuhan kegiatan pesantren.'},
  {id:'orang-tua-asuh', type:'Pendidikan', icon:'🤝', name:'Orang Tua Asuh', description:'Bantu kebutuhan pendidikan santri melalui program orang tua asuh.'},
  {id:'bangun-pesantren', type:'Wakaf', icon:'🏗️', name:'Bangun Pesantren', description:'Dukung pembangunan dan perbaikan sarana belajar di lingkungan pesantren.'},
  {id:'operasional-pesantren', type:'Sedekah', icon:'🏡', name:'Operasional Pesantren', description:'Bantu kebutuhan harian agar kegiatan belajar dan pembinaan santri dapat berjalan.'},
  {id:'zakat-maal', type:'Zakat', icon:'✦', name:'Zakat Maal', description:'Untuk zakat harta. Pastikan jenis, kewajiban, dan nominal zakat Anda sebelum melanjutkan.'},
  {id:'wakaf-sarana-ibadah', type:'Wakaf', icon:'🕌', name:'Wakaf Sarana Ibadah', description:'Dukung penyediaan fasilitas dan perlengkapan ibadah di lingkungan pesantren.'},
]);
export const programById = id => programs.find(program => program.id === id);
