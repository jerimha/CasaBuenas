import { api } from './api';

export const getReservationsReport = async () => {
  const response = await api.get('/reservations-report');
  return response.data;
};

export const getCheckinCheckoutReport = async () => {
  const response = await api.get('/checkin-checkout-report');
  return response.data;
};

export const getRoomAvailabilityReport = async () => {
  const response = await api.get('/room-availability-report');
  return response.data;
};

export const getBillingReport = async () => {
  const response = await api.get('/billing-report');
  return response.data;
};

export const getSalesReport = async () => {
  const response = await api.get('/sales-report');
  return response.data;
};

export const getRooms = async () => {
  const response = await api.get('/rooms');
  return response.data;
};
