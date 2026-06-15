import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Dashboard({auth}) {
    return (
        <AuthenticatedLayout
            user={auth.user}
        >
            <Head title="GEMA IA ASSISTANT" />

            <div className="py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
                <div className="max-w-4xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-2xl border border-gray-100 dark:border-gray-700">
                        <div className="p-6 text-gray-900 dark:text-gray-100 min-h-[60vh] flex flex-col justify-end">
                            
                            <div className="text-center text-gray-400 font-light mb-auto mt-10">
                                Inicie uma nova conversa...
                            </div>

                            <div className="mt-6 border-t dark:border-gray-700 pt-4">
                                <p className="text-sm text-gray-500 text-center">A Omnibar será construída aqui.</p>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
