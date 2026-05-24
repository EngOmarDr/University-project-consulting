class Appointment {
  final int day;
  final String startTime;
  final int numberOfHours;
  final String firstName;
  final String lastName;

  Appointment({
    required this.day,
    required this.startTime,
    required this.numberOfHours,
    required this.firstName,
    required this.lastName,
  });

  factory Appointment.fromJson(Map<String, dynamic> json) {
    return Appointment(
      day: json['day'],
      startTime: json['start_time'],
      numberOfHours: json['number_of_hours'],
      firstName: json["user"]['first_name'],
      lastName: json["user"]['last_name'],
    );
  }
}
