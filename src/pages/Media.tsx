import { Box, Container, Typography } from '@mui/material';
import { useEffect, useRef, useState } from 'react';
import BandNav from '../shared/components/BandNav';
import { videosUrl } from '../shared/utils/url';

type VideoLink = {
  title: string;
  url: string;
  embed_url: string;
};

type Frame = {
  aspect: string;
  wide: boolean;
};

function frameFromSize(width: number, height: number): Frame {
  return {
    aspect: `${width} / ${height}`,
    wide: width >= height,
  };
}

function fallbackFrame(pageUrl: string): Frame {
  if (pageUrl.includes('/shorts/')) {
    return { aspect: '9 / 16', wide: false };
  }

  return { aspect: '16 / 9', wide: true };
}

function youtubeId(embedUrl: string): string {
  return embedUrl.split('?')[0].split('/').filter(Boolean).pop() ?? '';
}

function playerSrc(embedUrl: string): string {
  const url = new URL(embedUrl);
  url.searchParams.set('enablejsapi', '1');
  url.searchParams.set('origin', window.location.origin);
  return url.toString();
}

type MediaPlayer = {
  pauseVideo: () => void;
  destroy: () => void;
};

type YouTubeNamespace = {
  Player: new (
    id: string,
    options: {
      events: {
        onStateChange: (event: { data: number }) => void;
      };
    },
  ) => MediaPlayer;
  PlayerState: { PLAYING: number };
};

function youtubeNamespace(): YouTubeNamespace | undefined {
  return (window as Window & { YT?: YouTubeNamespace }).YT;
}

let youtubeApi: Promise<void> | null = null;

function loadYouTubeApi(): Promise<void> {
  if (youtubeNamespace()?.Player) {
    return Promise.resolve();
  }

  if (youtubeApi) {
    return youtubeApi;
  }

  youtubeApi = new Promise((resolve) => {
    const page = window as Window & { onYouTubeIframeAPIReady?: () => void };
    const previous = page.onYouTubeIframeAPIReady;
    page.onYouTubeIframeAPIReady = () => {
      previous?.();
      resolve();
    };

    const script = document.createElement('script');
    script.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(script);
  });

  return youtubeApi;
}

export default function Media() {
  const [videos, setVideos] = useState<VideoLink[]>([]);
  const [frames, setFrames] = useState<Record<string, Frame>>({});
  const players = useRef(new Map<string, MediaPlayer>());

  useEffect(() => {
    let active = true;

    fetch(videosUrl)
      .then((response) => (response.ok ? response.json() : Promise.reject()))
      .then((data: { videos?: VideoLink[] }) => {
        if (active) {
          setVideos(Array.isArray(data.videos) ? data.videos : []);
        }
      })
      .catch(() => {
        if (active) {
          setVideos([]);
        }
      });

    return () => {
      active = false;
    };
  }, []);

  useEffect(() => {
    let active = true;

    videos.forEach((video) => {
      const id = youtubeId(video.embed_url);
      if (!id) {
        return;
      }

      const candidates = ['oardefault.jpg', 'oar2.jpg', 'oar1.jpg', 'oar3.jpg'];
      const probe = (index: number) => {
        if (!active || index >= candidates.length) {
          return;
        }

        const image = new Image();
        image.onload = () => {
          if (!active) {
            return;
          }
          if (image.naturalWidth < 200 || image.naturalHeight < 200) {
            probe(index + 1);
            return;
          }
          setFrames((current) => ({
            ...current,
            [video.embed_url]: frameFromSize(image.naturalWidth, image.naturalHeight),
          }));
        };
        image.onerror = () => probe(index + 1);
        image.src = `https://i.ytimg.com/vi/${id}/${candidates[index]}`;
      };

      probe(0);
    });

    return () => {
      active = false;
    };
  }, [videos]);

  useEffect(() => {
    let active = true;

    loadYouTubeApi().then(() => {
      const youtube = youtubeNamespace();
      if (!active || !youtube) {
        return;
      }

      videos.forEach((video) => {
        const videoId = youtubeId(video.embed_url);
        const playerId = `media-player-${videoId}`;
        if (!videoId || players.current.has(playerId) || !document.getElementById(playerId)) {
          return;
        }

        const player = new youtube.Player(playerId, {
          events: {
            onStateChange: (event) => {
              if (event.data !== youtube.PlayerState.PLAYING) {
                return;
              }

              players.current.forEach((other, otherId) => {
                if (otherId === playerId) {
                  return;
                }
                try {
                  other.pauseVideo();
                } catch {
                  // That player is not ready to pause.
                }
              });
            },
          },
        });
        players.current.set(playerId, player);
      });
    });

    return () => {
      active = false;
    };
  }, [videos]);

  useEffect(() => {
    const current = players.current;

    return () => {
      current.forEach((player) => {
        try {
          player.destroy();
        } catch {
          // The player was already removed.
        }
      });
      current.clear();
    };
  }, []);

  return (
    <Box sx={{ minHeight: '100vh' }}>
      <BandNav />
      <Container maxWidth="md" sx={{ py: { xs: 5, md: 8 } }}>
        <Typography variant="h3" component="h1">
          Media
        </Typography>
        {videos.length === 0 ? (
          <Typography align="center" sx={{ mt: 3 }} color="text.secondary">
            Videos show up here after they are added in the admin.
          </Typography>
        ) : (
          <Box
            component="ul"
            sx={{
              mt: 3,
              pl: 0,
              listStyle: 'none',
              display: 'grid',
              gridTemplateColumns: 'repeat(2, minmax(0, 1fr))',
              gap: 3,
            }}
          >
            {videos.map((video) => {
              const frame = frames[video.embed_url] ?? fallbackFrame(video.url);

              return (
                <Box
                  key={video.embed_url}
                  component="li"
                  sx={{
                    width: '100%',
                    maxWidth: frame.wide ? 'none' : 280,
                    gridColumn: frame.wide ? '1 / -1' : 'auto',
                    justifySelf: frame.wide ? 'stretch' : 'center',
                  }}
                >
                  <Box
                    sx={{
                      border: '2px solid',
                      borderColor: 'secondary.main',
                      borderRadius: 2,
                      overflow: 'hidden',
                      lineHeight: 0,
                      aspectRatio: frame.aspect,
                      backgroundColor: '#000',
                    }}
                  >
                    <Box
                      component="iframe"
                      id={`media-player-${youtubeId(video.embed_url)}`}
                      src={playerSrc(video.embed_url)}
                      title={video.title}
                      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                      allowFullScreen
                      sx={{ width: '100%', height: '100%', border: 0, display: 'block' }}
                    />
                  </Box>
                  <Typography align="center" sx={{ mt: 1, fontSize: '0.95rem' }}>
                    {video.title}
                  </Typography>
                </Box>
              );
            })}
          </Box>
        )}
      </Container>
    </Box>
  );
}
