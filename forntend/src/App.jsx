import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom'
import { AuthProvider } from './auth/AuthContext'
import HomePage from './pages/HomePage'
import FindScansPage from './pages/FindScansPage'
import CentersPage from './pages/CentersPage'
import ComparePage from './pages/ComparePage'
import DeviceInfoPage from './pages/DeviceInfoPage'
import PrescriptionPage from './pages/PrescriptionPage'
import PatientAuthPage from './pages/PatientAuthPage'
import ProfilePage from './pages/ProfilePage'
import SettingsPage from './pages/SettingsPage'
import CenterProfilePage from './pages/CenterProfilePage'
import CenterManagementPage from './pages/CenterManagementPage'
import CheckoutResultPage from './pages/CheckoutResultPage'

function AppRoutes() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/find-scan" element={<FindScansPage />} />
      <Route path="/discover-centers" element={<CentersPage />} />
      <Route path="/centers/:centerId" element={<CenterProfilePage />} />
      <Route path="/compare-options" element={<ComparePage />} />
      <Route path="/device-info/:centerDeviceId" element={<DeviceInfoPage />} />
      <Route path="/center/manage" element={<CenterManagementPage />} />
      <Route path="/checkout-result" element={<CheckoutResultPage />} />
      <Route path="/understand-prescription" element={<PrescriptionPage />} />
      <Route path="/patient/:mode" element={<PatientAuthPage />} />
      <Route path="/patient/profile" element={<ProfilePage />} />
      <Route path="/patient/settings" element={<SettingsPage />} />
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <AppRoutes />
      </AuthProvider>
    </BrowserRouter>
  )
}
