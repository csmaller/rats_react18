
import React, { useEffect, useState } from 'react';
import { Navigate, Route, Routes, useLocation } from 'react-router-dom';
import Home from './pages/Home';
import Epk from './pages/Epk';
import Media from './pages/Media';
import Shows from './pages/Shows';
import Member from './pages/Member';
import AdminLogin from './pages/AdminLogin';
import AdminPanel from './pages/AdminPanel';
import { Divider, Container, Box, Link } from '@mui/material';
import ScrollToTop from './shared/utils/scrollToTop';
import SocialLinks from './shared/components/SocialLinks';
import { adminUrl } from './shared/utils/url';
import { trackPage } from './shared/utils/trackPage';

const App: React.FC = () => {
  const [adminLoggedIn, setAdminLoggedIn] = useState(false);
  const location = useLocation();

  useEffect(() => {
    if (location.pathname !== '/' && location.pathname !== '/videos') {
      trackPage(location.pathname);
    }
  }, [location.pathname]);
 
  return (
      <Container
        disableGutters
        sx={{
          maxWidth: '100% !important',
          boxSizing: 'border-box',
          '@media (min-width: 1440px)': {
            px: '72px',
          },
        }}
      >
        <Routes>
          <Route path="/" element={<Home />} />
          <Route path="/epk" element={<Epk />} />
          <Route path="/media" element={<Media />} />
          <Route path="/gigs" element={<Shows schedule />} />
          <Route path="/members/:slug" element={<Member />} />
          <Route path="/videos" element={<Navigate to="/media" replace />} />
          <Route
            path="/admin"
            element={
              adminLoggedIn ? (
                <AdminPanel onLogout={() => setAdminLoggedIn(false)} />
              ) : (
                <AdminLogin onLogin={() => setAdminLoggedIn(true)} />
              )
            }
          />
        </Routes>
        <Box sx={{ mt: 4, mb: 2, textAlign: 'center', display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
          <Divider />
          <Box sx={{ mt: 2, mb: 3 }}>
            <SocialLinks size={76} />
          </Box>
          <Box sx={{ display: 'flex', gap: 2, alignItems: 'center', fontSize: '0.7rem' }}>
            <Box component="small" sx={{ fontSize: 'inherit' }}>
              &copy; {new Date().getFullYear()} Rats. All rights reserved.
            </Box>
            <Link href={adminUrl} color="inherit" underline="hover" sx={{ fontSize: 'inherit' }}>
              Admin
            </Link>
          </Box>
           <ScrollToTop />
        </Box> 
       
      </Container>
  );
};

export default App;
