import random

# Computer selects a random number between 1 and 50
random_number = random.randint(1, 50)

attempts = 0

print("🎯 Welcome to the Number Guessing Game!")
print("I have selected a number between 1 and 50.")

while True:
    try:
        guess = int(input("Enter your guess: "))
        attempts += 1

        if guess < 1 or guess > 50:
            print("⚠ Please enter a number between 1 and 50.")
            continue

        if guess > random_number:
            print("📉 Too High! Try again.")
        elif guess < random_number:
            print("📈 Too Low! Try again.")
        else:
            print("🎉 Congratulations! You guessed it correctly!")
            print("Total attempts used:", attempts)
            break

    except ValueError:
        print("⚠ Invalid input! Please enter a number.")