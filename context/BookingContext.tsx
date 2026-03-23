
import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { Booking, ServiceRequest } from '../types';
import { useAuth } from './AuthContext';
import { getApiUrl } from '../config';

interface BookingContextType {
  bookings: Booking[];
  serviceRequests: ServiceRequest[];
  addBooking: (booking: Omit<Booking, 'id' | 'status' | 'bookedAt' | 'userId'>, guestInfo?: { name: string, email: string, phone: string }, source?: 'Web' | 'AI_Chatbot') => Booking;
  cancelBooking: (bookingId: string) => Promise<boolean>;
  modifyBooking: (bookingId: string, newDates: { checkIn: string; checkOut?: string; startTime?: string }) => Promise<boolean>;
  updateBookingStatus: (bookingId: string, status: 'CONFIRMED' | 'CANCELLED' | 'COMPLETED') => Promise<boolean>;
  addServiceRequest: (request: Omit<ServiceRequest, 'id' | 'status' | 'requestedAt'>) => ServiceRequest;
  updateServiceRequestStatus: (requestId: string, status: 'PENDING' | 'IN_PROGRESS' | 'COMPLETED' | 'CANCELLED') => Promise<boolean>;
}

const BookingContext = createContext<BookingContextType | undefined>(undefined);

export const BookingProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { user } = useAuth();
  const [bookings, setBookings] = useState<Booking[]>([]);
  const [serviceRequests, setServiceRequests] = useState<ServiceRequest[]>([]);

  // --- FETCH BOOKINGS FROM MySQL ---
  useEffect(() => {
    const fetchBookings = async () => {
        try {
            const response = await fetch(getApiUrl(`get_bookings.php?user_id=${user?.id || 'guest'}&role=${user?.role || 'CUSTOMER'}`));
            if (response.ok) {
                const data = await response.json();
                if (Array.isArray(data)) {
                    setBookings(data);
                    localStorage.setItem('datvaloir_bookings', JSON.stringify(data));
                    return;
                }
            }
        } catch (e) {
            console.warn("Backend API not reachable for bookings, falling back to local storage.", e);
        }

        // Fallback to local storage
        const storedBookings = localStorage.getItem('datvaloir_bookings');
        if (storedBookings) {
            try { setBookings(JSON.parse(storedBookings)); } catch { setBookings([]); }
        }
    };

    fetchBookings();

    // --- FETCH SERVICE REQUESTS FROM MySQL ---
    const fetchServiceRequests = async () => {
        try {
            const res = await fetch(getApiUrl('get_service_requests.php'));
            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data)) {
                    setServiceRequests(data);
                    localStorage.setItem('datvaloir_service_requests', JSON.stringify(data));
                    return;
                }
            }
        } catch (e) {
            console.warn("Could not fetch service requests from API");
        }
        
        // Fallback
        const stored = localStorage.getItem('datvaloir_service_requests');
        if (stored) {
            try { setServiceRequests(JSON.parse(stored)); } catch { setServiceRequests([]); }
        }
    };

    fetchServiceRequests();
  }, [user]);

  // Sync to local storage (cache)
  useEffect(() => {
    if (bookings.length > 0) {
        localStorage.setItem('datvaloir_bookings', JSON.stringify(bookings));
    }
  }, [bookings]);

  useEffect(() => {
    if (serviceRequests.length > 0) {
        localStorage.setItem('datvaloir_service_requests', JSON.stringify(serviceRequests));
    }
  }, [serviceRequests]);

  // --- ADD BOOKING (MySQL + local) ---
  const addBooking = (newBookingData: Omit<Booking, 'id' | 'status' | 'bookedAt' | 'userId'>, guestInfo?: { name: string, email: string, phone: string }, source: 'Web' | 'AI_Chatbot' = 'Web'): Booking => {
      const ownerId = user ? user.email : (guestInfo?.email || 'guest');
      
      const newBooking: Booking = {
          ...newBookingData,
          id: 'RES-' + Math.random().toString(36).substr(2, 9).toUpperCase(),
          userId: ownerId,
          status: 'PENDING',
          bookedAt: new Date().toISOString(),
          source: source,
          guests: {
              ...newBookingData.guests,
              name: guestInfo?.name,
              phone: guestInfo?.phone
          }
      };

      const syncToBackend = async () => {
          try {
              const body = {
                  user_id: user?.id,
                  guest_email: guestInfo?.email,
                  guest_name: guestInfo?.name,
                  guest_phone: guestInfo?.phone,
                  item_type: newBooking.type,
                  item_id: newBooking.itemDetails.id,
                  check_in: newBooking.dates.checkIn,
                  check_out: newBooking.dates.checkOut || null,
                  total_amount: parseFloat(newBooking.totalPrice.replace(/[^0-9.]/g, '')),
                  price_at_booking: parseFloat(newBooking.totalPrice.replace(/[^0-9.]/g, '')),
                  payment_method: newBooking.paymentMethod,
                  booking_source: source
              };
              const res = await fetch(getApiUrl('book_room.php'), {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify(body)
              });
              if (res.ok) {
                  const result = await res.json();
                  if (result.status === 'success') {
                      setBookings(prev => prev.map(b => b.id === newBooking.id ? { ...b, id: result.booking_id, status: 'CONFIRMED' } : b));
                  }
              }
          } catch (e) {
              console.error("Failed to sync booking to MySQL", e);
              setBookings(prev => prev.map(b => b.id === newBooking.id ? { ...b, status: 'CONFIRMED' } : b));
          }
      };

      setBookings(prev => [newBooking, ...prev]);
      syncToBackend();
      
      return newBooking;
  };

  // --- CANCEL BOOKING (MySQL + local) ---
  const cancelBooking = async (bookingId: string): Promise<boolean> => {
      // Optimistic Update
      setBookings(prev => prev.map(b => b.id === bookingId ? { ...b, status: 'CANCELLED' } : b));

      try {
          const res = await fetch(getApiUrl('update_booking.php'), {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ booking_id: bookingId, action: 'update_status', status: 'CANCELLED' })
          });
          return res.ok;
      } catch (e) {
          console.error("Failed to cancel booking on backend", e);
          return true;
      }
  };

  // --- MODIFY BOOKING DATES (MySQL + local) ---
  const modifyBooking = async (bookingId: string, newDates: { checkIn: string; checkOut?: string; startTime?: string }): Promise<boolean> => {
      // Optimistic update
      setBookings(prev => prev.map(b => b.id === bookingId ? { ...b, dates: newDates } : b));

      try {
          await fetch(`/api/update_booking.php`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ 
                  booking_id: bookingId, 
                  action: 'modify_dates', 
                  check_in: newDates.checkIn, 
                  check_out: newDates.checkOut 
              })
          });
      } catch (e) {
          console.warn("Failed to sync date modification to MySQL");
      }
      return true;
  };

  // --- UPDATE BOOKING STATUS (MySQL + local) ---
  const updateBookingStatus = async (bookingId: string, status: 'CONFIRMED' | 'CANCELLED' | 'COMPLETED'): Promise<boolean> => {
      // Optimistic update
      setBookings(prev => prev.map(b => b.id === bookingId ? { ...b, status } : b));

      try {
          await fetch(`/api/update_booking.php`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ booking_id: bookingId, action: 'update_status', status })
          });
      } catch (e) {
          console.warn("Failed to sync status update to MySQL");
      }
      return true;
  };

  // --- ADD SERVICE REQUEST (MySQL + local) ---
  const addServiceRequest = (requestData: Omit<ServiceRequest, 'id' | 'status' | 'requestedAt'>): ServiceRequest => {
      const newRequest: ServiceRequest = {
          ...requestData,
          id: 'SRV-' + Math.random().toString(36).substr(2, 9).toUpperCase(),
          status: 'PENDING',
          requestedAt: new Date().toISOString()
      };

      // Sync to MySQL
      const syncToBackend = async () => {
          try {
              const res = await fetch(getApiUrl('manage_service_request.php'), {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify({
                      action: 'create',
                      roomNumber: requestData.roomNumber,
                      serviceType: requestData.serviceType,
                      details: requestData.details,
                      bookingId: requestData.bookingId || null
                  })
              });
              if (res.ok) {
                  const data = await res.json();
                  if (data.success && data.request) {
                      setServiceRequests(prev => prev.map(r => 
                          r.id === newRequest.id ? { ...r, id: data.request.id } : r
                      ));
                  }
              }
          } catch (e) {
              console.warn("Failed to sync service request to MySQL");
          }
      };

      setServiceRequests(prev => [newRequest, ...prev]);
      syncToBackend();
      return newRequest;
  };

  // --- UPDATE SERVICE REQUEST STATUS (MySQL + local) ---
  const updateServiceRequestStatus = async (requestId: string, status: 'PENDING' | 'IN_PROGRESS' | 'COMPLETED' | 'CANCELLED'): Promise<boolean> => {
      // Optimistic update
      setServiceRequests(prev => prev.map(r => r.id === requestId ? { ...r, status } : r));

      try {
          await fetch(getApiUrl('manage_service_request.php'), {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ action: 'update_status', id: requestId, status })
          });
      } catch (e) {
          console.warn("Failed to sync service request status to MySQL");
      }
      return true;
  };

  return (
    <BookingContext.Provider value={{ bookings, serviceRequests, addBooking, cancelBooking, modifyBooking, updateBookingStatus, addServiceRequest, updateServiceRequestStatus }}>
      {children}
    </BookingContext.Provider>
  );
};

export const useBooking = () => {
  const context = useContext(BookingContext);
  if (context === undefined) {
    throw new Error('useBooking must be used within a BookingProvider');
  }
  return context;
};
