import type { NextFunction, Request, Response, Router } from 'express';
import express from 'express';
import bcrypt from 'bcryptjs';
import {
  allocateCourtId,
  allocateCourtRequestId,
  allocateInvitationId,
  courtRequests,
  courtSessions,
  findUserById,
  findUserByUsername,
  invitations,
  legacyGames,
  playAt,
  remainingSpots,
  SPORTS,
  type Sport,
  type TimeChoice,
  type User,
} from './store.js';
import { isFuture, isPast, paginate, parseJakartaDateTime } from './helpers.js';

declare module 'express-session' {
  interface SessionData {
    userId?: number;
    intendedUrl?: string;
    flashStatus?: string;
    flashErrors?: string[];
    flashOld?: Record<string, string>;
  }
}

const loginAttempts = new Map<string, { count: number; resetAt: number }>();
const LOGIN_WINDOW_MS = 60_000;
const LOGIN_MAX_ATTEMPTS = 5;

function getCurrentUser(req: Request): User | null {
  return findUserById(req.session.userId) ?? null;
}

function parseIdParam(value: string | string[] | undefined): number | null {
  const raw = Array.isArray(value) ? value[0] : value;
  if (!raw || !/^\d+$/.test(raw)) return null;
  const parsed = Number.parseInt(raw, 10);
  return Number.isSafeInteger(parsed) && parsed > 0 ? parsed : null;
}

function redirectWithStatus(req: Request, res: Response, target: string, message: string): void {
  req.session.flashStatus = message;
  req.session.save(() => res.redirect(target));
}

function redirectWithErrors(
  req: Request,
  res: Response,
  target: string,
  errors: string[],
  oldInput?: Record<string, unknown>
): void {
  req.session.flashErrors = errors;
  if (oldInput) {
    const cleaned: Record<string, string> = {};
    for (const [key, val] of Object.entries(oldInput)) {
      if (key === 'password' || key === '_method') continue;
      if (typeof val === 'string') cleaned[key] = val;
    }
    req.session.flashOld = cleaned;
  }
  req.session.save(() => res.redirect(target));
}

function safeBackUrl(req: Request, fallback = '/'): string {
  const referer = req.get('Referer');
  if (!referer) return fallback;
  try {
    const parsed = new URL(referer, `http://${req.headers.host || 'localhost'}`);
    return parsed.pathname + parsed.search;
  } catch {
    return fallback;
  }
}

function requireAuth(req: Request, res: Response, next: NextFunction): void {
  const user = getCurrentUser(req);
  if (!user) {
    if (req.method === 'GET') {
      req.session.intendedUrl = req.originalUrl;
    }
    req.session.save(() => res.redirect('/login'));
    return;
  }
  next();
}

function requireGuest(req: Request, res: Response, next: NextFunction): void {
  if (getCurrentUser(req)) {
    res.redirect('/');
    return;
  }
  next();
}

function requireLevel(level: 'admin' | 'user') {
  return (req: Request, res: Response, next: NextFunction): void => {
    const user = getCurrentUser(req);
    if (!user || user.level.toLowerCase() !== level) {
      res.status(403).render('error', {
        title: 'Akses ditolak',
        code: 403,
        message: 'Kamu tidak memiliki izin untuk mengakses halaman ini.',
      });
      return;
    }
    next();
  };
}

function renderDashboard(req: Request, res: Response): void {
  const user = getCurrentUser(req);
  let nextMatch = null;
  let incoming = null;

  if (user) {
    const acceptedFuture = invitations
      .filter(
        (inv) =>
          (inv.organizer_id === user.id || inv.recipient_id === user.id) &&
          inv.status === 'accepted' &&
          isFuture(playAt(inv))
      )
      .sort((a, b) => playAt(a).getTime() - playAt(b).getTime());

    nextMatch = acceptedFuture[0] ?? null;

    const pendingIncoming = invitations
      .filter((inv) => inv.recipient_id === user.id && inv.status === 'pending')
      .sort((a, b) => b.id - a.id);

    incoming = pendingIncoming[0] ?? null;
  }

  const sessions = courtSessions
    .filter((c) => isFuture(c.scheduled_at) && remainingSpots(c) > 0)
    .sort((a, b) => a.scheduled_at.getTime() - b.scheduled_at.getTime())
    .slice(0, 2);

  res.render('index', {
    title: 'Beranda',
    sessions,
    nextMatch,
    incoming,
  });
}

function sendErrorPage(res: Response, code: number, title: string, message: string): void {
  res.status(code).render('error', { title, code, message });
}

export function createRouter(): Router {
  const router = express.Router();

  router.get('/', renderDashboard);
  router.get('/home', (_req, res) => res.redirect('/'));

  // Courts catalog & details (public)
  router.get('/lapangan', (req, res) => {
    const rawFilter = typeof req.query.sport === 'string' ? req.query.sport : '';
    const filter = SPORTS.includes(rawFilter as Sport) ? rawFilter : '';

    const openSessions = courtSessions
      .filter((c) => isFuture(c.scheduled_at) && remainingSpots(c) > 0)
      .filter((c) => (!filter ? true : c.sport === filter))
      .sort((a, b) => a.scheduled_at.getTime() - b.scheduled_at.getTime());

    const sessions = paginate(openSessions, req.query.page, 12, '/lapangan', 'page', req.query);

    const user = getCurrentUser(req);
    const mineList = user
      ? courtSessions
          .filter((c) => c.host_id === user.id)
          .sort((a, b) => b.scheduled_at.getTime() - a.scheduled_at.getTime())
      : null;

    const mine = mineList
      ? paginate(mineList, req.query.mine, 8, '/lapangan', 'mine', req.query)
      : null;

    res.render('courts/index', {
      title: 'Lapangan Terbuka',
      sessions,
      filter,
      mine,
    });
  });

  router.get('/lapangan/buka', requireAuth, (_req, res) => {
    res.render('courts/create', { title: 'Buka slot' });
  });

  router.get('/lapangan/:court', (req, res) => {
    const courtId = parseIdParam(req.params.court);
    const court = courtId ? courtSessions.find((c) => c.id === courtId) : undefined;
    if (!court) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Sesi lapangan tidak ditemukan.');
      return;
    }

    const user = getCurrentUser(req);
    const isHost = user?.id === court.host_id;
    const mine = user
      ? courtRequests.find((r) => r.court_session_id === court.id && r.user_id === user.id) ?? null
      : null;

    const allRequests = isHost
      ? courtRequests
          .filter((r) => r.court_session_id === court.id)
          .sort((a, b) => b.id - a.id)
      : [];

    const requests = isHost
      ? paginate(allRequests, req.query.page, 15, `/lapangan/${court.id}`, 'page', req.query)
      : null;

    res.render('courts/show', {
      title: court.title,
      court,
      isHost,
      mine,
      requests,
    });
  });

  // Guest auth routes
  router.get('/login', requireGuest, (_req, res) => {
    res.render('login', { title: 'Masuk' });
  });

  router.post('/proses_login', requireGuest, (req, res) => {
    const ipKey = req.ip || 'unknown';
    const now = Date.now();
    const record = loginAttempts.get(ipKey);
    if (record && record.resetAt > now && record.count >= LOGIN_MAX_ATTEMPTS) {
      res.status(429).render('error', {
        title: 'Terlalu banyak percobaan',
        code: 429,
        message: 'Terlalu banyak percobaan masuk. Coba lagi dalam 1 menit.',
      });
      return;
    }

    const username = typeof req.body.username === 'string' ? req.body.username.trim() : '';
    const password = typeof req.body.password === 'string' ? req.body.password : '';

    const errors: string[] = [];
    if (!username || username.length > 255) {
      errors.push('Username wajib diisi.');
    }
    if (!password || password.length > 4096) {
      errors.push('Kata sandi wajib diisi.');
    }
    if (errors.length > 0) {
      redirectWithErrors(req, res, '/login', errors, { username });
      return;
    }

    const user = findUserByUsername(username);
    if (!user || !bcrypt.compareSync(password, user.passwordHash)) {
      const current = !record || record.resetAt <= now ? { count: 1, resetAt: now + LOGIN_WINDOW_MS } : { count: record.count + 1, resetAt: record.resetAt };
      loginAttempts.set(ipKey, current);
      redirectWithErrors(req, res, '/login', ['Username atau kata sandi salah.'], { username });
      return;
    }

    loginAttempts.delete(ipKey);
    const intended = req.session.intendedUrl;
    req.session.regenerate((err) => {
      if (err) {
        redirectWithErrors(req, res, '/login', ['Gagal memulai sesi. Coba lagi.'], { username });
        return;
      }
      req.session.userId = user.id;
      const defaultDest = user.level === 'admin' ? '/admin' : '/';
      const dest = intended && intended.startsWith('/') ? intended : defaultDest;
      req.session.save(() => res.redirect(dest));
    });
  });

  // Auth-only routes
  router.post('/logout', requireAuth, (req, res) => {
    req.session.destroy(() => {
      res.redirect('/login');
    });
  });

  router.all('/logout', (_req, res) => {
    res.status(405).render('error', {
      title: 'Metode tidak diizinkan',
      code: 405,
      message: 'Gunakan tombol Keluar untuk mengakhiri sesi.',
    });
  });

  router.get('/admin', requireAuth, requireLevel('admin'), renderDashboard);
  router.get('/user', requireAuth, requireLevel('user'), (_req, res) => res.redirect('/'));

  // Courts mutations
  router.post('/lapangan', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const title = typeof req.body.title === 'string' ? req.body.title.trim() : '';
    const sport = typeof req.body.sport === 'string' ? req.body.sport.trim() : '';
    const scheduledRaw = typeof req.body.scheduled_at === 'string' ? req.body.scheduled_at.trim() : '';
    const location = typeof req.body.location === 'string' ? req.body.location.trim() : '';
    const notesRaw = typeof req.body.notes === 'string' ? req.body.notes.trim() : '';
    const spotsRaw = Number.parseInt(String(req.body.spots ?? ''), 10);

    const errors: string[] = [];
    if (!title || title.length > 80) errors.push('Nama sesi wajib diisi (maksimal 80 karakter).');
    if (!SPORTS.includes(sport as Sport)) errors.push('Pilih olahraga yang tersedia.');
    const scheduledAt = parseJakartaDateTime(scheduledRaw);
    if (!scheduledAt || !isFuture(scheduledAt)) {
      errors.push('Waktu sesi harus berupa tanggal & jam valid di masa depan.');
    }
    if (!location || location.length > 255) errors.push('Lokasi wajib diisi.');
    if (notesRaw.length > 500) errors.push('Catatan maksimal 500 karakter.');
    if (Number.isNaN(spotsRaw) || spotsRaw < 1 || spotsRaw > 20) {
      errors.push('Jumlah tempat tersedia harus antara 1 sampai 20.');
    }

    if (errors.length > 0 || !scheduledAt) {
      redirectWithErrors(req, res, '/lapangan/buka', errors, req.body);
      return;
    }

    const court = {
      id: allocateCourtId(),
      host_id: user.id,
      title,
      sport: sport as Sport,
      scheduled_at: scheduledAt,
      location,
      notes: notesRaw || null,
      spots: spotsRaw,
      spots_taken: 0,
      created_at: new Date(),
    };
    courtSessions.push(court);
    redirectWithStatus(req, res, `/lapangan/${court.id}`, 'Slot kamu sudah terbit.');
  });

  router.post('/lapangan/:court/gabung', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const courtId = parseIdParam(req.params.court);
    const court = courtId ? courtSessions.find((c) => c.id === courtId) : undefined;
    if (!court) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Sesi lapangan tidak ditemukan.');
      return;
    }
    if (court.host_id === user.id) {
      sendErrorPage(res, 403, 'Akses ditolak', 'Penyelenggara tidak dapat meminta gabung ke sesinya sendiri.');
      return;
    }
    if (isPast(court.scheduled_at) || remainingSpots(court) <= 0) {
      sendErrorPage(res, 409, 'Tidak tersedia', 'Sesi sudah penuh atau sudah lewat.');
      return;
    }

    const existing = courtRequests.find(
      (r) => r.court_session_id === court.id && r.user_id === user.id
    );
    if (!existing) {
      courtRequests.push({
        id: allocateCourtRequestId(),
        court_session_id: court.id,
        user_id: user.id,
        status: 'pending',
        created_at: new Date(),
      });
    }
    redirectWithStatus(req, res, safeBackUrl(req, `/lapangan/${court.id}`), 'Permintaan gabung tercatat.');
  });

  router.delete('/lapangan/:court/gabung', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const courtId = parseIdParam(req.params.court);
    if (!courtId) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Sesi lapangan tidak ditemukan.');
      return;
    }
    const idx = courtRequests.findIndex(
      (r) => r.court_session_id === courtId && r.user_id === user.id && r.status === 'pending'
    );
    let deleted = false;
    if (idx !== -1) {
      courtRequests.splice(idx, 1);
      deleted = true;
    }
    redirectWithStatus(
      req,
      res,
      safeBackUrl(req, `/lapangan/${courtId}`),
      deleted ? 'Permintaan dibatalkan.' : 'Tidak ada permintaan menunggu yang bisa dibatalkan.'
    );
  });

  router.post('/lapangan/:court/permintaan/:entry', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const courtId = parseIdParam(req.params.court);
    const entryId = parseIdParam(req.params.entry);
    const court = courtId ? courtSessions.find((c) => c.id === courtId) : undefined;
    if (!court || !entryId) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Sesi lapangan tidak ditemukan.');
      return;
    }
    if (court.host_id !== user.id) {
      sendErrorPage(res, 403, 'Akses ditolak', 'Hanya penyelenggara yang bisa memutuskan permintaan gabung.');
      return;
    }

    const response = typeof req.body.response === 'string' ? req.body.response : '';
    if (response !== 'accepted' && response !== 'declined') {
      redirectWithErrors(req, res, safeBackUrl(req, `/lapangan/${court.id}`), ['Pilihan keputusan tidak valid.']);
      return;
    }

    const entry = courtRequests.find((r) => r.id === entryId && r.court_session_id === court.id);
    if (!entry || entry.status !== 'pending') {
      sendErrorPage(res, 409, 'Konflik', 'Permintaan sudah dijawab atau dibatalkan.');
      return;
    }

    if (response === 'accepted') {
      if (isPast(court.scheduled_at) || remainingSpots(court) <= 0) {
        sendErrorPage(res, 409, 'Konflik', 'Sesi sudah penuh atau sudah dimulai.');
        return;
      }
      court.spots_taken += 1;
    }

    entry.status = response;
    redirectWithStatus(req, res, safeBackUrl(req, `/lapangan/${court.id}`), 'Jawaban untuk permintaan gabung tersimpan.');
  });

  // Invitations & planning
  router.get('/ajakan/:invitation', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const invId = parseIdParam(req.params.invitation);
    const invitation = invId ? invitations.find((i) => i.id === invId) : undefined;
    if (!invitation) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Ajakan tidak ditemukan.');
      return;
    }
    if (invitation.organizer_id !== user.id && invitation.recipient_id !== user.id) {
      sendErrorPage(res, 403, 'Akses ditolak', 'Kamu tidak terhubung dengan ajakan ini.');
      return;
    }

    const confirmingBackup = req.query.cadangan === '1' || req.query.cadangan === 'true';
    res.render('invitations/show', {
      title: `Ajakan ${invitation.sport}`,
      invitation,
      confirmingBackup,
    });
  });

  router.post('/ajakan/:invitation/pilih', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const invId = parseIdParam(req.params.invitation);
    const invitation = invId ? invitations.find((i) => i.id === invId) : undefined;
    if (!invitation) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Ajakan tidak ditemukan.');
      return;
    }
    if (invitation.organizer_id !== user.id && invitation.recipient_id !== user.id) {
      sendErrorPage(res, 403, 'Akses ditolak', 'Kamu tidak terhubung dengan ajakan ini.');
      return;
    }

    const choice = typeof req.body.choice === 'string' ? req.body.choice : '';
    if (choice !== 'primary' && choice !== 'alternate') {
      redirectWithErrors(req, res, safeBackUrl(req, `/ajakan/${invitation.id}`), ['Pilihan jam tidak valid.']);
      return;
    }

    const chosenTime = choice === 'primary' ? invitation.scheduled_at : invitation.alternate_at;
    if (invitation.status !== 'pending' || !invitation.alternate_at || !chosenTime || !isFuture(chosenTime)) {
      redirectWithErrors(req, res, safeBackUrl(req, `/ajakan/${invitation.id}`), [
        'Pilihan ini sudah lewat atau ajakan sudah selesai.',
      ]);
      return;
    }

    if (invitation.organizer_id === user.id) {
      invitation.organizer_choice = choice as TimeChoice;
    } else {
      invitation.recipient_choice = choice as TimeChoice;
    }

    const matched = invitation.organizer_choice === invitation.recipient_choice;
    if (matched) {
      invitation.status = 'accepted';
    }

    redirectWithStatus(
      req,
      res,
      safeBackUrl(req, `/ajakan/${invitation.id}`),
      matched ? 'Jadwal terkunci.' : 'Pilihan jam tersimpan.'
    );
  });

  router.post('/ajakan/:invitation/lokasi', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const invId = parseIdParam(req.params.invitation);
    const invitation = invId ? invitations.find((i) => i.id === invId) : undefined;
    if (!invitation) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Ajakan tidak ditemukan.');
      return;
    }
    if (invitation.organizer_id !== user.id) {
      sendErrorPage(res, 403, 'Akses ditolak', 'Hanya pengajak yang bisa memindahkan ke Rencana B.');
      return;
    }

    const targetTime = invitation.recipient_choice === 'alternate' && invitation.alternate_at
      ? invitation.alternate_at
      : invitation.scheduled_at;

    if (
      invitation.status !== 'accepted' ||
      !invitation.backup_location ||
      invitation.backup_active ||
      !isFuture(targetTime)
    ) {
      sendErrorPage(res, 409, 'Konflik', 'Lokasi cadangan tidak tersedia untuk sesi ini.');
      return;
    }

    invitation.backup_active = true;
    redirectWithStatus(
      req,
      res,
      `/ajakan/${invitation.id}`,
      'Lokasi dipindah ke Rencana B. Jam main tetap sama.'
    );
  });

  router.get('/profil', requireAuth, (_req, res) => {
    res.render('profil', { title: 'Profil' });
  });

  router.get('/menu', requireAuth, (_req, res) => {
    res.render('menu', { title: 'Pilih olahraga' });
  });

  router.get('/permainan', requireAuth, (req, res) => {
    const selectedSport = typeof req.query.sport === 'string' ? req.query.sport : '';
    res.render('permainan', {
      title: 'Buat ajakan',
      selectedSport,
    });
  });

  router.post('/permainan', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const sport = typeof req.body.sport === 'string' ? req.body.sport.trim() : '';
    const username = typeof req.body.username === 'string' ? req.body.username.trim() : '';
    const scheduledRaw = typeof req.body.scheduled_at === 'string' ? req.body.scheduled_at.trim() : '';
    const alternateRaw = typeof req.body.alternate_at === 'string' ? req.body.alternate_at.trim() : '';
    const location = typeof req.body.location === 'string' ? req.body.location.trim() : '';
    const backupLocationRaw = typeof req.body.backup_location === 'string' ? req.body.backup_location.trim() : '';
    const organizerChoiceRaw = typeof req.body.organizer_choice === 'string' && req.body.organizer_choice
      ? req.body.organizer_choice.trim()
      : 'primary';

    const errors: string[] = [];
    if (!SPORTS.includes(sport as Sport)) errors.push('Pilih olahraga Tennis atau Badminton.');
    if (!username || username.length > 255) errors.push('Username teman wajib diisi.');

    const scheduledAt = parseJakartaDateTime(scheduledRaw);
    if (!scheduledAt || !isFuture(scheduledAt)) {
      errors.push('Jam pertama harus valid dan berada di masa depan.');
    }

    let alternateAt: Date | null = null;
    if (alternateRaw) {
      alternateAt = parseJakartaDateTime(alternateRaw);
      if (!alternateAt || !isFuture(alternateAt)) {
        errors.push('Jam kedua harus valid dan berada di masa depan.');
      } else if (scheduledAt && alternateAt.getTime() === scheduledAt.getTime()) {
        errors.push('Jam kedua harus berbeda dari jam pertama.');
      }
    }

    if (!location || location.length > 255) errors.push('Lokasi utama wajib diisi.');
    if (backupLocationRaw.length > 255) errors.push('Lokasi cadangan maksimal 255 karakter.');
    if (backupLocationRaw && backupLocationRaw === location) {
      errors.push('Lokasi cadangan harus berbeda dari lokasi utama.');
    }
    if (organizerChoiceRaw !== 'primary' && organizerChoiceRaw !== 'alternate') {
      errors.push('Pilihan jam tidak valid.');
    }
    if (organizerChoiceRaw === 'alternate' && !alternateAt) {
      errors.push('Isi pilihan jam kedua terlebih dahulu.');
    }

    const recipient = findUserByUsername(username);
    if (!recipient || recipient.id === user.id) {
      errors.push('Pilih username pengguna lain yang terdaftar.');
    }

    if (errors.length > 0 || !scheduledAt || !recipient) {
      redirectWithErrors(req, res, '/permainan', errors, req.body);
      return;
    }

    const existing = invitations.find(
      (i) =>
        i.organizer_id === user.id &&
        i.recipient_id === recipient.id &&
        i.sport === sport &&
        i.scheduled_at.getTime() === scheduledAt.getTime() &&
        i.location === location
    );

    if (existing) {
      const dest = existing.alternate_at || existing.backup_location ? `/ajakan/${existing.id}` : '/aktivitas';
      redirectWithStatus(req, res, dest, 'Ajakan ini sudah dikirim.');
      return;
    }

    const created = {
      id: allocateInvitationId(),
      organizer_id: user.id,
      recipient_id: recipient.id,
      sport: sport as Sport,
      scheduled_at: scheduledAt,
      location,
      alternate_at: alternateAt,
      backup_location: backupLocationRaw || null,
      organizer_choice: organizerChoiceRaw as TimeChoice,
      recipient_choice: null,
      backup_active: false,
      status: 'pending' as const,
      created_at: new Date(),
    };
    invitations.push(created);

    const dest = created.alternate_at || created.backup_location ? `/ajakan/${created.id}` : '/aktivitas';
    redirectWithStatus(req, res, dest, 'Ajakan bermain dikirim.');
  });

  router.get('/aktivitas', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const myInvitations = invitations
      .filter((i) => i.organizer_id === user.id || i.recipient_id === user.id)
      .sort((a, b) => b.id - a.id);

    const myLegacy = legacyGames
      .filter((g) => g.id_user === user.id)
      .sort((a, b) => a.Jadwal.localeCompare(b.Jadwal) || a.Teman.localeCompare(b.Teman));

    res.render('aktivitas', {
      title: 'Agenda',
      invitations: paginate(myInvitations, req.query.page, 15, '/aktivitas', 'page', req.query),
      legacyGames: paginate(myLegacy, req.query.riwayat, 15, '/aktivitas', 'riwayat', req.query),
    });
  });

  router.get('/pemberitahuan', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const incoming = invitations
      .filter((i) => i.recipient_id === user.id)
      .sort((a, b) => b.id - a.id);

    res.render('pemberitahuan', {
      title: 'Ajakan',
      invitations: paginate(incoming, req.query.page, 15, '/pemberitahuan', 'page', req.query),
    });
  });

  router.post('/pemberitahuan/:invitation', requireAuth, (req, res) => {
    const user = getCurrentUser(req)!;
    const invId = parseIdParam(req.params.invitation);
    const invitation = invId ? invitations.find((i) => i.id === invId) : undefined;
    if (!invitation) {
      sendErrorPage(res, 404, 'Tidak ditemukan', 'Ajakan tidak ditemukan.');
      return;
    }
    if (invitation.recipient_id !== user.id) {
      sendErrorPage(res, 403, 'Akses ditolak', 'Hanya penerima yang bisa menjawab ajakan ini.');
      return;
    }

    const response = typeof req.body.response === 'string' ? req.body.response : '';
    if (response !== 'accepted' && response !== 'declined') {
      redirectWithErrors(req, res, '/pemberitahuan', ['Pilihan jawaban tidak valid.']);
      return;
    }

    if (response === 'accepted' && invitation.status === 'pending') {
      if (invitation.alternate_at) {
        res.redirect(`/ajakan/${invitation.id}`);
        return;
      }
      if (isPast(invitation.scheduled_at)) {
        sendErrorPage(res, 409, 'Konflik', 'Jadwal sudah lewat.');
        return;
      }
    }

    if (invitation.status !== 'pending') {
      redirectWithStatus(req, res, '/pemberitahuan', 'Ajakan ini sudah dijawab.');
      return;
    }

    invitation.status = response;
    redirectWithStatus(req, res, '/pemberitahuan', 'Jawaban untuk ajakan bermain tersimpan.');
  });

  router.get('/batal', requireAuth, (_req, res) => res.redirect('/pemberitahuan'));

  return router;
}
