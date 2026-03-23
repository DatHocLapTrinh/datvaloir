import React, { createContext, useContext, useState, useEffect } from 'react';
import { getApiUrl } from '../config';
import { SystemConfig } from '../types';

const defaultConfig: SystemConfig = {
  hotelName: 'Dat Valoir Hotels',
  hotline: '+84 999 999 999',
  email: 'concierge@datvaloir.com',
  address: '123 Luxury Avenue, District 1, HCMC, Vietnam',
  maxGuestsPerRoom: 4,
  defaultServiceFee: 5,
  maintenanceMode: false,
  homepageNotification: 'Welcome to Dat Valoir - Experience Luxury Redefined',
  enableBooking: true,
};

interface SystemConfigContextType {
  config: SystemConfig;
  updateConfig: (newConfig: Partial<SystemConfig>) => void;
}

const SystemConfigContext = createContext<SystemConfigContextType | undefined>(undefined);

export const SystemConfigProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [config, setConfig] = useState<SystemConfig>(() => {
    const saved = localStorage.getItem('systemConfig');
    return saved ? JSON.parse(saved) : defaultConfig;
  });

  // Fetch from MySQL on init
  useEffect(() => {
    const fetchConfig = async () => {
      try {
        const res = await fetch(getApiUrl('get_system_config.php'));
        if (res.ok) {
          const data = await res.json();
          if (data && typeof data === 'object' && !data.error) {
            const merged = { ...defaultConfig, ...data };
            setConfig(merged);
            localStorage.setItem('systemConfig', JSON.stringify(merged));
          }
        }
      } catch (e) {
        console.warn("Could not fetch system config from API, using localStorage");
      }
    };
    fetchConfig();
  }, []);

  // Persist to localStorage
  useEffect(() => {
    localStorage.setItem('systemConfig', JSON.stringify(config));
  }, [config]);

  const updateConfig = async (newConfig: Partial<SystemConfig>) => {
    const updated = { ...config, ...newConfig };
    setConfig(updated);
    
    // Sync to MySQL
    try {
      await fetch(getApiUrl('update_system_config.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(newConfig)
      });
    } catch (e) {
      console.warn("Could not save config to MySQL");
    }
  };

  return (
    <SystemConfigContext.Provider value={{ config, updateConfig }}>
      {children}
    </SystemConfigContext.Provider>
  );
};

export const useSystemConfig = () => {
  const context = useContext(SystemConfigContext);
  if (!context) {
    throw new Error('useSystemConfig must be used within a SystemConfigProvider');
  }
  return context;
};
