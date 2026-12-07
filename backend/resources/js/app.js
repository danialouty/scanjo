import './bootstrap';

import Alpine from 'alpinejs';
import { medicalCenters } from './medical-centers';
import { adminTable } from './admin-table';
import { adminUsers } from './admin-users';
import { adminOverview } from './admin-overview';

window.Alpine = Alpine;

Alpine.data('medicalCenters', medicalCenters);
Alpine.data('adminTable', adminTable);
Alpine.data('adminUsers', adminUsers);
Alpine.data('adminOverview', adminOverview);

Alpine.start();
