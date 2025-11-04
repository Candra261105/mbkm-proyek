export interface Student {
  nipd: string;
  nama: string;
  kelas: string;
  jurusan: string;
  angkatan?: string;
}

export interface Guest {
  nama: string;
  alamat: string;
  instansi?: string;
}

export interface Visit {
  id: string;
  type: 'student' | 'guest';
  nipd?: string;
  nama: string;
  kelas?: string;
  jurusan?: string;
  alamat?: string;
  instansi?: string;
  activity: 'membaca' | 'meminjam' | 'berkunjung';
  timestamp: Date;
  date: string;
  time: string;
}

export interface VisitStats {
  daily: { [key: string]: number };
  weekly: { [key: string]: number };
  monthly: { [key: string]: number };
  yearly: { [key: string]: number };
}