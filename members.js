// =====================
//  MEMBERS MANAGEMENT
// =====================

let members = [];

// Load members by club ID
function viewMembers(id) {
  // Store the club ID and redirect to club-members.html with the parameter
  window.location.href = "club-members.html?club_id=" + id;
}

// Fetch and render members from API (called from club-members.html)
function fetchAndRenderMembers(clubId) {
  const fd = new FormData();
  fd.append('id', clubId);
  
  fetch('get_members.php', {
    method: 'POST',
    body: fd
  })
    .then(r => {
      if (!r.ok) {
        console.error('get_members failed', r.status);
        return null;
      }
      return r.json().catch(err => { console.error('get_members json parse', err); return null; });
    })
    .then(data => {
      if (data && data.success) {
        members = data.members || [];
        renderMembers();
      } else {
        const err = data ? (data.error || 'Unknown error') : 'Invalid response';
        console.error('Error loading members:', err);
        const memberList = document.getElementById('membersList');
        if (memberList) {
          memberList.innerHTML = '<p>No members found</p>';
        }
      }
    })
    .catch(err => {
      console.error('Network error fetchAndRenderMembers:', err);
      const memberList = document.getElementById('membersList');
      if (memberList) {
        memberList.innerHTML = '<p>Error loading members</p>';
      }
    });
}

// Render members in club-members.html
function renderMembers() {
  const membersList = document.getElementById('membersList');
  if (!membersList) return;
  
  membersList.innerHTML = '';
  document.getElementById('memberCount').textContent = members.length;

  // Mettre à jour les images UNE SEULE FOIS avant la boucle
  if (members.length > 0) {
    document.getElementById('clubPhoto').src = members[0].club_photo;
    document.getElementById('clubLogo').src = members[0].club_logo;
   document.getElementById('clubLogo').style.display = 'block';
    document.getElementById('clubName').textContent = members[0].club_name;
  }
  

  members.forEach(member => {
    const memberItem = document.createElement('li');
    memberItem.className = 'member-item';

    const avatar = document.createElement('div');
    avatar.className = 'member-avatar';
    const firstLetter = member.student_name.charAt(0).toUpperCase();
    avatar.textContent = firstLetter;

    const name = document.createElement('span');
    name.className = 'member-name';
    name.textContent = member.student_name;

    memberItem.appendChild(avatar);
    memberItem.appendChild(name);
    membersList.appendChild(memberItem);
  });
}


// Update statistics
function updateStats() {
  const sc = document.getElementById("memberCount");
  if (sc) sc.innerText = members.length;
}
