import { createBrowserRouter } from "react-router";
import { Layout } from "./components/Layout";
import { Dashboard } from "./pages/Dashboard";
import { Bookings } from "./pages/Bookings";
import { Rooms } from "./pages/Rooms";
import { Analytics } from "./pages/Analytics";
import { GuestExperience } from "./pages/GuestExperience";
import { BillPayment } from "./pages/BillPayment";
import { Reports } from "./pages/Reports";
import { GuestBooking } from "./pages/GuestBooking";
import { Login } from "./pages/Login";

export const router = createBrowserRouter([
  {
    path: "/login",
    Component: Login,
  },
  {
    path: "/",
    Component: Layout,
    children: [
      { index: true, Component: Dashboard },
      { path: "bookings", Component: Bookings },
      { path: "rooms", Component: Rooms },
      { path: "analytics", Component: Analytics },
      { path: "guest-experience", Component: GuestExperience },
      { path: "bill-payment", Component: BillPayment },
      { path: "reports", Component: Reports },
      { path: "guest-booking", Component: GuestBooking },
    ],
  },
]);
