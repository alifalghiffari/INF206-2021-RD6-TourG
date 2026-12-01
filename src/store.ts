import bcrypt from 'bcryptjs';
import { toJakartaInputDefault } from './helpers.js';

export const SPORTS = ['Tennis', 'Badminton'] as const;
export type Sport = (typeof SPORTS)[number];
export type InvitationStatus = 'pending' | 'accepted' | 'declined';
export type TimeChoice = 'primary' | 'alternate';
export type RequestStatus = 'pending' | 'accepted' | 'declined';

export interface User {
  id: number;
  name: string;
  username: string;
  email: string;
  passwordHash: string;
  level: 'user' | 'admin';
}

export interface GameInvitation {
  id: number;
  organizer_id: number;
  recipient_id: number;
  sport: Sport;
  scheduled_at: Date;
  location: string;
  alternate_at: Date | null;
  backup_location: string | null;
  organizer_choice: TimeChoice;
  recipient_choice: TimeChoice | null;
  backup_active: boolean;
  status: InvitationStatus;
  created_at: Date;
}

export interface CourtSession {
  id: number;
  host_id: number;
  title: string;
  sport: Sport;
  scheduled_at: Date;
  location: string;
  notes: string | null;
  spots: number;
  spots_taken: number;
  created_at: Date;
}

export interface CourtRequest {
  id: number;
  court_session_id: number;
  user_id: number;
  status: RequestStatus;
  created_at: Date;
}

export interface LegacyGame {
  id: number;
  id_user: number;
  Teman: string;
  Jadwal: string;
  Lokasi: string;
}

const demoHash = bcrypt.hashSync('password12345', 10);

export const users: User[] = [
  {
    id: 1,
    name: 'Pemain Satu',
    username: 'pemain1',
    email: 'pemain1@example.test',
    passwordHash: demoHash,
    level: 'user',
  },
  {
    id: 2,
    name: 'Pemain Dua',
    username: 'pemain2',
    email: 'pemain2@example.test',
    passwordHash: demoHash,
    level: 'user',
  },
  {
    id: 3,
    name: 'Raka Pratama',
    username: 'raka',
    email: 'raka@example.test',
    passwordHash: demoHash,
    level: 'user',
  },
  {
    id: 4,
    name: 'Pengelola TourG',
    username: 'pengelola',
    email: 'pengelola@example.test',
    passwordHash: demoHash,
    level: 'admin',
  },
];

export const invitations: GameInvitation[] = [
  {
    id: 1,
    organizer_id: 1,
    recipient_id: 2,
    sport: 'Tennis',
    scheduled_at: toJakartaInputDefault(1, 16, 30),
    location: 'Lapangan Pango',
    alternate_at: null,
    backup_location: 'Arena Indoor',
    organizer_choice: 'primary',
    recipient_choice: 'primary',
    backup_active: false,
    status: 'accepted',
    created_at: new Date(Date.now() - 3600_000),
  },
  {
    id: 2,
    organizer_id: 2,
    recipient_id: 1,
    sport: 'Badminton',
    scheduled_at: toJakartaInputDefault(2, 18, 0),
    location: 'Lapangan Neusu',
    alternate_at: toJakartaInputDefault(3, 19, 0),
    backup_location: 'GOR Harapan',
    organizer_choice: 'alternate',
    recipient_choice: null,
    backup_active: false,
    status: 'pending',
    created_at: new Date(Date.now() - 1800_000),
  },
];

export const courtSessions: CourtSession[] = [
  {
    id: 1,
    host_id: 2,
    title: 'Tennis Sore Pango',
    sport: 'Tennis',
    scheduled_at: toJakartaInputDefault(1, 17, 0),
    location: 'Lapangan Pango',
    notes: 'Bawa raket sendiri, bola sudah tersedia.',
    spots: 2,
    spots_taken: 0,
    created_at: new Date(Date.now() - 7200_000),
  },
  {
    id: 2,
    host_id: 3,
    title: 'Badminton Pagi Gampong',
    sport: 'Badminton',
    scheduled_at: toJakartaInputDefault(2, 8, 0),
    location: 'GOR Lambhuk',
    notes: 'Main santai double, terbuka untuk pemula dan menengah.',
    spots: 3,
    spots_taken: 1,
    created_at: new Date(Date.now() - 5400_000),
  },
  {
    id: 3,
    host_id: 2,
    title: 'Latihan Tennis Malam',
    sport: 'Tennis',
    scheduled_at: toJakartaInputDefault(3, 19, 30),
    location: 'Lapangan Blang Padang',
    notes: 'Lapangan berlampu, siap main meski sore mendung.',
    spots: 2,
    spots_taken: 0,
    created_at: new Date(Date.now() - 3600_000),
  },
];

export const courtRequests: CourtRequest[] = [
  {
    id: 1,
    court_session_id: 2,
    user_id: 2,
    status: 'accepted',
    created_at: new Date(Date.now() - 3000_000),
  },
];

export const legacyGames: LegacyGame[] = [
  {
    id: 1,
    id_user: 1,
    Teman: 'Raka Pratama',
    Jadwal: 'Jumat sore',
    Lokasi: 'Lapangan Lama',
  },
];

let nextInvitationId = 3;
let nextCourtId = 4;
let nextCourtRequestId = 2;

export function allocateInvitationId(): number {
  return nextInvitationId++;
}

export function allocateCourtId(): number {
  return nextCourtId++;
}

export function allocateCourtRequestId(): number {
  return nextCourtRequestId++;
}

export function findUserById(id: number | undefined | null): User | undefined {
  if (!id) return undefined;
  return users.find((u) => u.id === id);
}

export function findUserByUsername(username: string): User | undefined {
  return users.find((u) => u.username === username);
}

export function playAt(inv: GameInvitation): Date {
  if (inv.status === 'accepted' && inv.recipient_choice === 'alternate' && inv.alternate_at) {
    return inv.alternate_at;
  }
  return inv.scheduled_at;
}

export function playLocation(inv: GameInvitation): string {
  return inv.backup_active && inv.backup_location ? inv.backup_location : inv.location;
}

export function statusLabel(inv: GameInvitation): string {
  switch (inv.status) {
    case 'pending':
      return 'Menunggu jawaban';
    case 'accepted':
      return 'Diterima';
    case 'declined':
      return 'Ditolak';
  }
}

export function remainingSpots(court: CourtSession): number {
  return Math.max(0, court.spots - court.spots_taken);
}
