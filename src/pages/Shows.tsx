import ChevronLeftIcon from '@mui/icons-material/ChevronLeft';
import ChevronRightIcon from '@mui/icons-material/ChevronRight';
import CloseIcon from '@mui/icons-material/Close';
import { Box, Container, Dialog, DialogContent, IconButton, Link, Typography } from '@mui/material';
import { useEffect, useMemo, useState } from 'react';
import { Link as RouterLink } from 'react-router-dom';
import BandNav from '../shared/components/BandNav';
import { gigsScheduleUrl, gigsUrl } from '../shared/utils/url';

type Gig = {
  id: number;
  date: string;
  date_label: string;
  starts_at: string;
  ends_at: string;
  venue: string;
  location: string | null;
  description: string | null;
  flyer: string | null;
};

type Props = {
  schedule?: boolean;
};

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

function denverToday(): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Denver',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date());
}

function dateKey(date: Date): string {
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${date.getFullYear()}-${month}-${day}`;
}

function calendarCells(year: number, month: number): { key: string; day: number; inMonth: boolean }[] {
  const firstWeekday = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const cells: { key: string; day: number; inMonth: boolean }[] = [];

  for (let index = 0; index < firstWeekday; index += 1) {
    const date = new Date(year, month, index - firstWeekday + 1);
    cells.push({ key: dateKey(date), day: date.getDate(), inMonth: false });
  }

  for (let day = 1; day <= daysInMonth; day += 1) {
    cells.push({ key: dateKey(new Date(year, month, day)), day, inMonth: true });
  }

  const trailing = (7 - (cells.length % 7)) % 7;
  for (let index = 1; index <= trailing; index += 1) {
    const date = new Date(year, month + 1, index);
    cells.push({ key: dateKey(date), day: date.getDate(), inMonth: false });
  }

  return cells;
}

function GigCard({ gig, onSelect }: { gig: Gig; onSelect: (gig: Gig) => void }) {
  return (
    <Box
      component="button"
      type="button"
      onClick={() => onSelect(gig)}
      aria-label={`View ${gig.venue}`}
      sx={{
        display: 'grid',
        gridTemplateColumns: gig.flyer ? { xs: '1fr', sm: 'minmax(140px, 220px) 1fr' } : '1fr',
        gap: 2,
        alignItems: 'center',
        width: '100%',
        border: '2px solid',
        borderColor: 'secondary.main',
        borderRadius: 2,
        overflow: 'hidden',
        p: gig.flyer ? 0 : 2,
        color: 'inherit',
        font: 'inherit',
        textAlign: 'left',
        background: 'transparent',
        cursor: 'pointer',
      }}
    >
      {gig.flyer && (
        <Box
          component="img"
          src={gig.flyer}
          alt={`${gig.venue} flyer`}
          sx={{ width: '100%', height: '100%', maxHeight: { xs: 420, sm: 'none' }, objectFit: 'cover', display: 'block' }}
        />
      )}
      <Box sx={{ p: gig.flyer ? 2 : 0, textAlign: 'left' }}>
        <Typography sx={{ fontWeight: 700 }}>{gig.date_label}</Typography>
        <Typography sx={{ mt: 0.5 }}>{gig.venue}</Typography>
        {gig.location && <Typography color="text.secondary">{gig.location}</Typography>}
        <Typography color="text.secondary">
          {gig.starts_at} – {gig.ends_at}
        </Typography>
        {gig.description && (
          <Typography sx={{ mt: 1, whiteSpace: 'pre-wrap' }}>{gig.description}</Typography>
        )}
      </Box>
    </Box>
  );
}

function GigDialog({ gig, onClose }: { gig: Gig | null; onClose: () => void }) {
  return (
    <Dialog
      open={Boolean(gig)}
      onClose={onClose}
      aria-labelledby="gig-dialog-title"
      PaperProps={{
        sx: {
          position: 'relative',
          display: 'flex',
          flexDirection: 'column',
          width: 'min(920px, calc(100vw - 16px))',
          maxWidth: 'calc(100vw - 16px)',
          height: gig?.flyer ? 'calc(100dvh - 16px)' : 'auto',
          maxHeight: 'calc(100dvh - 16px)',
          m: '8px',
          overflow: 'hidden',
          boxSizing: 'border-box',
          border: '3px solid #ffb300',
          borderRadius: '8px',
          bgcolor: 'background.paper',
        },
      }}
    >
      {gig?.flyer && (
        <Box sx={{ flex: '1 1 auto', minHeight: 0, display: 'flex', alignItems: 'center', justifyContent: 'center', bgcolor: '#000' }}>
          <Box
            component="img"
            src={gig.flyer}
            alt={`${gig.venue} flyer`}
            sx={{ display: 'block', maxWidth: '100%', maxHeight: '100%', width: 'auto', height: 'auto', objectFit: 'contain' }}
          />
        </Box>
      )}
      <IconButton aria-label="Close" onClick={onClose} sx={{ position: 'absolute', top: 8, right: 8, zIndex: 1, color: '#fff', bgcolor: 'rgba(0,0,0,0.55)', '&:hover': { bgcolor: 'rgba(0,0,0,0.75)' } }}>
        <CloseIcon />
      </IconButton>
      {gig && (
        <DialogContent sx={{ flex: '0 0 auto', textAlign: 'left', py: 1.5 }}>
          <Typography id="gig-dialog-title" sx={{ fontWeight: 700 }}>{gig.date_label}</Typography>
          <Typography sx={{ mt: 0.5 }}>{gig.venue}</Typography>
          {gig.location && <Typography color="text.secondary">{gig.location}</Typography>}
          <Typography color="text.secondary">
            {gig.starts_at} – {gig.ends_at}
          </Typography>
          {gig.description && (
            <Typography sx={{ mt: 1, whiteSpace: 'pre-wrap' }}>{gig.description}</Typography>
          )}
        </DialogContent>
      )}
    </Dialog>
  );
}

function GigCalendar({ gigs, today, onSelect }: { gigs: Gig[]; today: string; onSelect: (gig: Gig) => void }) {
  const [cursor, setCursor] = useState(() => {
    const [year, month] = today.split('-').map(Number);
    return { year, month: month - 1 };
  });
  const cells = useMemo(() => calendarCells(cursor.year, cursor.month), [cursor]);
  const byDate = useMemo(() => {
    const grouped = new Map<string, Gig[]>();
    gigs.forEach((gig) => {
      grouped.set(gig.date, [...(grouped.get(gig.date) ?? []), gig]);
    });
    return grouped;
  }, [gigs]);
  const label = new Date(cursor.year, cursor.month, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

  function move(delta: number) {
    const next = new Date(cursor.year, cursor.month + delta, 1);
    setCursor({ year: next.getFullYear(), month: next.getMonth() });
  }

  return (
    <Box sx={{ mt: 3 }}>
      <Box sx={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', mb: 1 }}>
        <IconButton aria-label="Previous month" onClick={() => move(-1)}>
          <ChevronLeftIcon />
        </IconButton>
        <Typography component="h3" sx={{ fontSize: { xs: '1.25rem', sm: '1.5rem' } }}>{label}</Typography>
        <IconButton aria-label="Next month" onClick={() => move(1)}>
          <ChevronRightIcon />
        </IconButton>
      </Box>
      <Box sx={{ display: 'grid', gridTemplateColumns: 'repeat(7, minmax(0, 1fr))', gap: 0.5 }}>
        {weekdays.map((weekday) => (
          <Typography key={weekday} align="center" color="text.secondary" sx={{ fontSize: { xs: '0.7rem', sm: '0.8rem' } }}>
            {weekday}
          </Typography>
        ))}
        {cells.map((cell) => {
          const dayGigs = byDate.get(cell.key) ?? [];
          return (
            <Box
              key={cell.key}
              sx={{
                minHeight: { xs: 72, sm: 108 },
                p: 0.5,
                border: '1px solid',
                borderColor: cell.key === today ? 'secondary.main' : 'divider',
                borderRadius: 1,
                opacity: cell.inMonth ? 1 : 0.35,
                overflow: 'hidden',
              }}
            >
              <Typography sx={{ fontSize: '0.75rem', fontWeight: cell.key === today ? 700 : 400 }}>{cell.day}</Typography>
              {dayGigs.map((gig) => (
                <Box
                  key={gig.id}
                  component="button"
                  type="button"
                  onClick={() => onSelect(gig)}
                  aria-label={`View ${gig.venue}`}
                  sx={{
                    display: 'block',
                    width: '100%',
                    mt: 0.5,
                    px: 0.5,
                    py: 0.25,
                    border: gig.date < today ? '1px solid' : 0,
                    borderColor: 'secondary.main',
                    borderRadius: 0.5,
                    cursor: 'pointer',
                    font: 'inherit',
                    fontSize: { xs: '0.62rem', sm: '0.75rem' },
                    lineHeight: 1.2,
                    textAlign: 'left',
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap',
                    bgcolor: gig.date < today ? 'transparent' : 'secondary.main',
                    color: gig.date < today ? 'text.secondary' : '#111',
                  }}
                >
                  {gig.venue}
                </Box>
              ))}
            </Box>
          );
        })}
      </Box>
    </Box>
  );
}

export default function Shows({ schedule = false }: Props) {
  const [gigs, setGigs] = useState<Gig[]>([]);
  const [ready, setReady] = useState(false);
  const [selected, setSelected] = useState<Gig | null>(null);
  const today = denverToday();

  useEffect(() => {
    let active = true;

    fetch(schedule ? gigsScheduleUrl : gigsUrl)
      .then((response) => (response.ok ? response.json() : Promise.reject()))
      .then((data: { gigs?: Gig[] }) => {
        if (active) {
          setGigs(Array.isArray(data.gigs) ? data.gigs : []);
        }
      })
      .catch(() => {
        if (active) {
          setGigs([]);
        }
      })
      .finally(() => {
        if (active) {
          setReady(true);
        }
      });

    return () => {
      active = false;
    };
  }, [schedule]);

  const list = (
    <>
      <Typography variant="h3" component="h2">
        {schedule ? 'Gig Schedule' : 'Shows'}
      </Typography>
      {!ready ? null : schedule ? (
        <GigCalendar gigs={gigs} today={today} onSelect={setSelected} />
      ) : gigs.length === 0 ? (
        <Typography align="center" color="text.secondary" sx={{ mt: 2 }}>
          No upcoming shows.
        </Typography>
      ) : (
        <Box sx={{ mt: 3, display: 'grid', gap: 3 }}>
          {gigs.map((gig) => (
            <GigCard key={gig.id} gig={gig} onSelect={setSelected} />
          ))}
        </Box>
      )}
      {!schedule && (
        <Typography align="center" sx={{ mt: 3 }}>
          <Link component={RouterLink} to="/gigs" color="secondary">
            Gig Schedule
          </Link>
        </Typography>
      )}
      <GigDialog gig={selected} onClose={() => setSelected(null)} />
    </>
  );

  if (schedule) {
    return (
      <Box sx={{ minHeight: '100vh' }}>
        <BandNav />
        <Container maxWidth="lg" sx={{ py: { xs: 5, md: 8 } }}>
          {list}
        </Container>
      </Box>
    );
  }

  return (
    <Box component="section" id="shows" sx={{ py: { xs: 4, md: 6 } }}>
      <Container maxWidth="md">{list}</Container>
    </Box>
  );
}
