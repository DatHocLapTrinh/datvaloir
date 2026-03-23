
import React, { createContext, useContext, useState, useEffect } from 'react';
import { UserProfile, simpleHash } from './UserContext';
import { getApiUrl } from '../config';

// Simplified User Interface for Session State
export interface User {
  id: string;
  name: string;
  email: string;
  phone: string;
  role: 'CUSTOMER' | 'STAFF' | 'ADMIN';
}

interface AuthContextType {
  user: User | null;
  isLoading: boolean;
  login: (email: string, password: string) => Promise<User>;
  logout: () => void;
  isAuthenticated: boolean;
  hasRole: (roles: User['role'][]) => boolean;
  updateProfile: (data: Partial<User>) => Promise<User>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  // Check Session on Mount
  useEffect(() => {
    const session = localStorage.getItem('datvaloir_session');
    if (session) {
      const parsedSession = JSON.parse(session);
      
      // Auto-clean old Vietnamese cached names
      if (parsedSession.name && parsedSession.name.includes("Tổng quản lý")) {
          parsedSession.name = "Admin";
          localStorage.setItem('datvaloir_session', JSON.stringify(parsedSession));
      } else if (parsedSession.name && typeof parsedSession.name === "string" && parsedSession.name.includes("Nhân viên")) {
          parsedSession.name = "Staff";
          localStorage.setItem('datvaloir_session', JSON.stringify(parsedSession));
      }
      
      setUser(parsedSession);
    }
    setIsLoading(false);
  }, []);

  const login = async (email: string, password: string): Promise<User> => {
    const response = await fetch(getApiUrl('login.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password })
    });

    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.message || 'Login failed');
    }

    const sessionUser: User = result.user;
    
    setUser(sessionUser);
    localStorage.setItem('datvaloir_session', JSON.stringify(sessionUser));
    
    // --- SYNC GUEST DATA TO MYSQL ---
    syncGuestData(sessionUser.id);
    
    return sessionUser;
  };

  const syncGuestData = async (userId: string) => {
    const storedBookings = localStorage.getItem('datvaloir_bookings');
    if (!storedBookings) return;

    try {
        const bookings = JSON.parse(storedBookings);
        if (bookings.length === 0) return;

        console.log("Syncing guest bookings to MySQL...", bookings.length);
        const response = await fetch(getApiUrl('sync_bookings.php'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, bookings })
        });

        if (response.ok) {
            const result = await response.json();
            console.log("Sync Success:", result.message);
            // Clear local bookings after sync to avoid duplicates later
            // localStorage.removeItem('datvaloir_bookings'); 
            // Note: We might want to keep them for offline view, but MySQL is primary now.
        }
    } catch (e) {
        console.warn("Failed to sync guest data:", e);
    }
  };

  const logout = () => {
    setUser(null);
    localStorage.removeItem('datvaloir_session');
  };

  const hasRole = (roles: User['role'][]) => {
      return user ? roles.includes(user.role) : false;
  };

  const updateProfile = async (data: Partial<User>): Promise<User> => {
      if (!user) throw new Error("No user logged in");
      
      const response = await fetch(getApiUrl('update_profile.php'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ ...user, ...data })
      });

      const result = await response.json();

      if (!response.ok) {
          throw new Error(result.message || 'Profile update failed');
      }

      const updatedUser: User = { ...user, ...result.user };
      setUser(updatedUser);
      localStorage.setItem('datvaloir_session', JSON.stringify(updatedUser));
      
      return updatedUser;
  }

  return (
    <AuthContext.Provider value={{ user, isLoading, login, logout, isAuthenticated: !!user, hasRole, updateProfile }}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (context === undefined) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};
