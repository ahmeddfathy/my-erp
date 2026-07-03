import { APP_CONFIG } from '../config/app';

const AppHeader = () => {
  return (
    <header className="bg-white shadow-sm border-b border-gray-200">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex justify-between items-center h-16">
          <div className="flex items-center">
            <div className="flex-shrink-0">
              <h1 className="text-2xl font-bold text-blue-600">
                {APP_CONFIG.name}
              </h1>
              <p className="text-sm text-gray-500">
                {APP_CONFIG.description}
              </p>
            </div>
          </div>
          
          <div className="flex items-center space-x-4">
            <div className="text-sm text-gray-500">
              Version {APP_CONFIG.version}
            </div>
          </div>
        </div>
      </div>
    </header>
  );
};

export default AppHeader;
