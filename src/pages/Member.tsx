import { Box, Container, Typography } from '@mui/material';
import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import BandNav from '../shared/components/BandNav';
import { memberUrl } from '../shared/utils/url';

type MemberProfile = {
  name: string;
  instruments: string;
  bio: string;
  photo: string | null;
  photos: string[];
};

export default function Member() {
  const { slug = '' } = useParams();
  const [member, setMember] = useState<MemberProfile | null>(null);
  const [missing, setMissing] = useState(false);

  useEffect(() => {
    let active = true;
    setMember(null);
    setMissing(false);

    fetch(memberUrl(slug))
      .then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
      .then((data: MemberProfile) => {
        if (active) {
          setMember({
            name: data.name,
            instruments: data.instruments ?? '',
            bio: data.bio ?? '',
            photo: data.photo ?? null,
            photos: Array.isArray(data.photos) ? data.photos : [],
          });
        }
      })
      .catch(() => {
        if (active) {
          setMissing(true);
        }
      });

    return () => {
      active = false;
    };
  }, [slug]);

  const paragraphs = (member?.bio ?? '')
    .split(/\n\s*\n/)
    .map((paragraph) => paragraph.trim())
    .filter(Boolean);

  return (
    <Box sx={{ minHeight: '100vh' }}>
      <BandNav />
      <Container maxWidth="lg" sx={{ py: { xs: 5, md: 8 } }}>
        {missing && (
          <Typography align="center" color="text.secondary">
            That member is not on the lineup.
          </Typography>
        )}
        {member && (
          <>
            <Box sx={{ display: 'flex', alignItems: 'flex-start', gap: { xs: 2, md: 4 } }}>
              {member.photo && (
                <Box
                  component="img"
                  src={member.photo}
                  alt=""
                  sx={{
                    width: '50%',
                    flexShrink: 0,
                    aspectRatio: '3 / 4',
                    objectFit: 'cover',
                    display: 'block',
                    border: '2px solid',
                    borderColor: 'secondary.main',
                  }}
                />
              )}
              <Box sx={{ flex: 1, minWidth: 0 }}>
                <Typography variant="h3" component="h1" align="left" sx={{ textAlign: 'left' }}>
                  {member.name}
                </Typography>
                {member.instruments && (
                  <Typography sx={{ mt: 1, textAlign: 'left' }} color="text.secondary">
                    {member.instruments}
                  </Typography>
                )}
                {paragraphs.map((paragraph) => (
                  <Typography key={paragraph.slice(0, 48)} sx={{ mt: 2, textAlign: 'left' }}>
                    {paragraph}
                  </Typography>
                ))}
              </Box>
            </Box>
            {member.photos.filter((photo) => photo !== member.photo).length > 0 && (
              <Box
                sx={{
                  mt: 4,
                  display: 'grid',
                  gridTemplateColumns: { xs: '1fr', md: 'repeat(4, minmax(0, 1fr))' },
                  gap: 2,
                }}
              >
                {member.photos
                  .filter((photo) => photo !== member.photo)
                  .map((photo) => (
                    <Box
                      key={photo}
                      component="img"
                      src={photo}
                      alt=""
                      sx={{
                        width: '100%',
                        aspectRatio: '3 / 4',
                        objectFit: 'cover',
                        display: 'block',
                        border: '2px solid',
                        borderColor: 'secondary.main',
                      }}
                    />
                  ))}
              </Box>
            )}
          </>
        )}
      </Container>
    </Box>
  );
}
