async function testFetchUsers() {
    try {
        const response = await fetch('http://localhost/login/backend/admin_get_users.php');
        console.log('Response Status:', response.status); // Log response status
        if (!response.ok) {
            console.error('HTTP error:', response.statusText);
            return;
        }
        const data = await response.json();
        
        if (!data.users) {
            console.error('No users found');
            return;
        }

        console.log('Fetched Users:', data.users);
    } catch (error) {
        console.error('Error fetching users:', error);
    }
}

testFetchUsers();
