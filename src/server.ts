import path from 'node:path';
import { fileURLToPath } from 'node:url';
import express from 'express';
import session from 'express-session';
import {
  formatDateTimeShort,
  formatDayDateLong,
  formatDayDateShort,
  formatDayLong,
  formatTimeWib,
  isFuture,
  isPast,
  TIMEZONE,
} from './helpers.js';
import { createRouter } from './routes.js';
import {
  findUserById,
  playAt,
  playLocation,
  remainingSpots,
  SPORTS,
  statusLabel,
} from './store.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

const app = express();
const PORT = Number.parseInt(process.env.PORT || '3000', 10) || 3000;

app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(rootDir, 'views'));

app.use(express.static(path.join(rootDir, 'public')));
app.use(express.urlencoded({ extended: false }));

app.use((req, _res, next) => {
  if (req.method === 'POST' && req.body && typeof req.body._method === 'string') {
    const override = req.body._method.toUpperCase();
    if (override === 'DELETE' || override === 'PUT' || override === 'PATCH') {
      req.method = override;
    }
  }
  next();
});

app.use(
  session({
    secret: process.env.SESSION_SECRET || 'tourg-local-session-secret',
    resave: false,
    saveUninitialized: false,
    cookie: {
      httpOnly: true,
      sameSite: 'lax',
    },
  })
);

app.use((req, res, next) => {
  const user = findUserById(req.session.userId) ?? null;
  res.locals.user = user;
  res.locals.currentPath = req.path;
  res.locals.flashStatus = req.session.flashStatus ?? null;
  res.locals.errors = req.session.flashErrors ?? [];
  res.locals.old = req.session.flashOld ?? {};

  delete req.session.flashStatus;
  delete req.session.flashErrors;
  delete req.session.flashOld;

  res.locals.SPORTS = SPORTS;
  res.locals.TIMEZONE = TIMEZONE;
  res.locals.formatTimeWib = formatTimeWib;
  res.locals.formatDayLong = formatDayLong;
  res.locals.formatDayDateLong = formatDayDateLong;
  res.locals.formatDayDateShort = formatDayDateShort;
  res.locals.formatDateTimeShort = formatDateTimeShort;
  res.locals.isFuture = isFuture;
  res.locals.isPast = isPast;
  res.locals.playAt = playAt;
  res.locals.playLocation = playLocation;
  res.locals.statusLabel = statusLabel;
  res.locals.remainingSpots = remainingSpots;
  res.locals.findUserById = findUserById;
  res.locals.bodyClass = '';

  res.locals.isNavActive = (key: string): boolean => {
    const p = req.path;
    switch (key) {
      case 'home':
        return p === '/' || p === '/admin';
      case 'aktivitas':
        return p === '/aktivitas' || p.startsWith('/aktivitas/');
      case 'lapangan':
        return p === '/lapangan' || p.startsWith('/lapangan/');
      case 'pemberitahuan':
        return (
          p === '/pemberitahuan' ||
          p.startsWith('/pemberitahuan/') ||
          p === '/permainan' ||
          p === '/menu' ||
          p.startsWith('/ajakan/')
        );
      case 'profil':
        return p === '/profil';
      default:
        return false;
    }
  };

  next();
});

app.use('/', createRouter());

app.use((_req, res) => {
  res.status(404).render('error', {
    title: 'Tidak ditemukan',
    code: 404,
    message: 'Halaman yang kamu cari tidak ditemukan.',
  });
});

app.listen(PORT, '0.0.0.0', () => {
  console.log(`TourG server running on http://0.0.0.0:${PORT}`);
});
