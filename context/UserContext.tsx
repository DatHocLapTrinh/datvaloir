
import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { getApiUrl } from '../config';

// --- SECURITY UTILS (Simulation) ---
export const simpleHash = (str: string) => {
    return btoa(str + "_salt_datvaloir").split('').reverse().join('');
};

export interface UserProfile {
  id: string;
  db_id?: number;
  name: string;
  email: string;
  phone: string;
  role: 'ADMIN' | 'STAFF' | 'CUSTOMER';
  status: 'ACTIVE' | 'INACTIVE';
  joinedAt: string;
  passwordHash: string; 
  spent?: number; 
}

interface UserContextType {
  users: UserProfile[];
  isLoading: boolean;
  addUser: (user: Omit<UserProfile, 'id' | 'joinedAt' | 'status' | 'passwordHash'> & { password?: string }) => void;
  updateUser: (id: string, data: Partial<UserProfile>) => void;
  deleteUser: (id: string) => void;
  seedDatabase: () => void;
  refreshUsers: () => void;
}

const UserContext = createContext<UserContextType | undefined>(undefined);

export const UserProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [users, setUsers] = useState<UserProfile[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [isInitialized, setIsInitialized] = useState(false);

  // --- 1. INITIALIZATION: Fetch from MySQL first, fallback to localStorage ---
  const fetchUsers = useCallback(async () => {
    setIsLoading(true);
    try {
      const res = await fetch(getApiUrl('get_users.php'));
      if (res.ok) {
        const data = await res.json();
        if (Array.isArray(data) && data.length > 0) {
          const mapped: UserProfile[] = data.map((u: any) => ({
            id: u.id,
            db_id: u.db_id,
            name: u.name,
            email: u.email,
            phone: u.phone || '',
            role: u.role as 'ADMIN' | 'STAFF' | 'CUSTOMER',
            status: u.status as 'ACTIVE' | 'INACTIVE',
            joinedAt: u.joinedAt,
            passwordHash: '***',
            spent: u.spent || 0
          }));
          setUsers(mapped);
          // Also update localStorage as cache
          localStorage.setItem('datvaloir_users_db', JSON.stringify(mapped));
          setIsLoading(false);
          setIsInitialized(true);
          return;
        }
      }
    } catch (e) {
      console.warn("Could not fetch users from API, using localStorage fallback");
    }
    
    // Fallback: localStorage
    const storedUsers = localStorage.getItem('datvaloir_users_db');
    if (storedUsers) {
      try {
        const parsed = JSON.parse(storedUsers);
        if (Array.isArray(parsed)) {
          setUsers(parsed);
        } else {
          seedDatabase();
        }
      } catch (e) {
        seedDatabase();
      }
    } else {
      seedDatabase();
    }
    setIsLoading(false);
    setIsInitialized(true);
  }, []);

  useEffect(() => {
    fetchUsers();
  }, [fetchUsers]);

  // --- 2. PERSISTENCE ---
  useEffect(() => {
    if (isInitialized) {
      localStorage.setItem('datvaloir_users_db', JSON.stringify(users));
    }
  }, [users, isInitialized]);

  const seedDatabase = () => {
    const initialUsers: UserProfile[] = [
      { 
        id: 'u-admin', name: 'Director Valoir', email: 'admin@gmail.com', 
        phone: '+84 900 000 001', role: 'ADMIN', status: 'ACTIVE', 
        joinedAt: '2020-01-01', passwordHash: simpleHash('12345') 
      },
      { 
        id: 'u-staff', name: 'Sarah Concierge', email: 'staff@gmail.com', 
        phone: '+84 900 000 002', role: 'STAFF', status: 'ACTIVE', 
        joinedAt: '2023-05-15', passwordHash: simpleHash('12345')
      },
      { 
        id: 'u-cust1', name: 'Mr. John Doe', email: 'customer@gmail.com', 
        phone: '+1 555 0199', role: 'CUSTOMER', status: 'ACTIVE', 
        joinedAt: '2023-10-10', spent: 5200, passwordHash: simpleHash('12345')
      }
    ];
    setUsers(initialUsers);
  };

  // --- 3. CRUD OPERATIONS (MySQL + local state) ---

  const addUser = useCallback(async (userData: Omit<UserProfile, 'id' | 'joinedAt' | 'status' | 'passwordHash'> & { password?: string }) => {
    // Try MySQL first
    try {
      const res = await fetch(getApiUrl('manage_user.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'create', ...userData })
      });
      if (res.ok) {
        const data = await res.json();
        if (data.success && data.user) {
          const newUser: UserProfile = {
            ...data.user,
            passwordHash: '***',
            status: 'ACTIVE',
            spent: 0
          };
          setUsers(prev => [newUser, ...prev]);
          return;
        }
      }
    } catch (e) {
      console.warn("API create user failed, falling back to local");
    }

    // Fallback: local
    setUsers(prev => {
      if (prev.some(u => u.email.toLowerCase() === userData.email.toLowerCase())) {
        console.warn("Email already registered");
        return prev;
      }
      const newUser: UserProfile = {
        id: 'u-' + Math.random().toString(36).substr(2, 9),
        name: userData.name, email: userData.email, phone: userData.phone,
        role: userData.role, status: 'ACTIVE',
        joinedAt: new Date().toISOString().split('T')[0],
        passwordHash: simpleHash(userData.password || '12345'),
        spent: 0
      };
      return [newUser, ...prev];
    });
  }, []);

  const updateUser = useCallback(async (id: string, data: Partial<UserProfile>) => {
    // Update local state immediately
    setUsers(prev => prev.map(user => user.id === id ? { ...user, ...data } : user));
    
    try {
      await fetch(getApiUrl('manage_user.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'update', id, ...data })
      });
    } catch (e) {
      console.warn("API update user failed");
    }
  }, []);

  const deleteUser = useCallback(async (id: string) => {
    if (id === 'u-admin' || id === 'u-1') {
      console.warn("System Protection: Cannot delete the root Admin.");
      return;
    }
    
    // Update local state immediately
    setUsers(prev => prev.filter(user => user.id !== id));
    
    // Sync to MySQL
    try {
      await fetch(getApiUrl('manage_user.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', id })
      });
    } catch (e) {
      console.warn("API delete user failed");
    }
  }, []);

  const refreshUsers = useCallback(() => {
    fetchUsers();
  }, [fetchUsers]);

  return (
    <UserContext.Provider value={{ users, isLoading, addUser, updateUser, deleteUser, seedDatabase, refreshUsers }}>
      {children}
    </UserContext.Provider>
  );
};

export const useUserDatabase = () => {
  const context = useContext(UserContext);
  if (context === undefined) {
    throw new Error('useUserDatabase must be used within a UserProvider');
  }
  return context;
};
