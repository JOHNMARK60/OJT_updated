$(document).ready(function () {

    // --- EDIT USER LOGIC ---
    $(".editUserBtn").click(function () {
        var id = $(this).data("id");
        
        $.ajax({
            url: "../controllers/users/readOne.php", // Ensure this path is correct
            type: "GET",
            data: { 
                id: id,
                csrf_token: $("#csrf_token").val()
            },
            dataType: "json",
            success: function (user) {
                // Fills the modal/form inputs with user data
                $("#user_id").val(user.id);
                $("#user_name").val(user.name);
                $("#user_email").val(user.email);
                // If you have a modal, trigger it here: e.g., $('#editModal').modal('show');
            },
            error: function (xhr) {
                Swal.fire({
                    title: "Error!",
                    text: "Failed to fetch user data: " + xhr.responseText,
                    icon: "error"
                });
            }
        });
    });

    // --- DELETE USER LOGIC ---
    $(".deleteUserBtn").click(function () {
        var id = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "../controllers/users/delete.php", // Ensure this path is correct
                    type: "POST",
                    data: { 
                        id: id, 
                        csrf_token: $("#csrf_token").val()
                    },
                    dataType: "json",
                    success: function (user) {
                        if (user.status) {
                            let timerInterval;
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                html: user.message + " This will close in <b></b> milliseconds.",
                                timer: 2000,
                                timerProgressBar: true,
                                didOpen: () => {
                                    Swal.showLoading();
                                    const timer = Swal.getPopup().querySelector("b");
                                    timerInterval = setInterval(() => {
                                        // FIXED: Added backticks for template literal
                                        timer.textContent = `${Swal.getTimerLeft()}`; 
                                    }, 100);
                                },
                                willClose: () => {
                                    clearInterval(timerInterval);
                                }
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: "Error!",
                                text: user.message,
                                icon: "error"
                            });
                        }
                    },
                    error: function (xhr) {
                        Swal.fire({
                            title: "Error!",
                            text: "Request failed: " + xhr.statusText,
                            icon: "error"
                        });
                    }
                });
            }
        });
    });

});
